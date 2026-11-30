<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderArticle;
use App\Services\OrderArticleWorkflow;
use App\Support\ArticleContentSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderArticleController extends Controller
{
    public function resubmit(Request $request, Order $order, ArticleContentSanitizer $sanitizer, OrderArticleWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->role === UserRole::Advertiser && $order->advertiser_id === $request->user()->id, 404);
        abort_unless($order->service === 'guest_post' && $order->status === 'paid', 404);

        $article = $order->article;
        abort_unless($article && $article->status === 'revision_requested', 409, 'This article is not awaiting a revision.');

        $validated = $request->validate([
            'article_title' => ['required', 'string', 'max:255'],
            'article_content' => [
                'nullable',
                Rule::requiredIf(! $request->hasFile('article_document') && ! $article->article_file_path),
                'string',
                'max:500000',
            ],
            'article_document' => [
                'nullable',
                Rule::requiredIf(! filled($request->input('article_content')) && ! $article->article_file_path),
                'file',
                'max:20480',
                'mimes:doc,docx,pdf',
            ],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'target_url' => ['nullable', 'url:http,https', 'max:2048'],
            'anchor_text' => ['nullable', 'string', 'max:255'],
            'special_instructions' => ['nullable', 'string', 'max:5000'],
        ]);

        $files = $this->storeFiles($request, $order, $article);
        $article->update([
            ...$this->articleFields($validated, $sanitizer),
            ...$files,
            'status' => 'under_review',
            'publisher_feedback' => null,
            'revision_count' => $article->revision_count + 1,
            'submitted_at' => now(),
            'reviewed_at' => null,
        ]);

        $workflow->announce($article, $request->user(), 'The buyer revised and resubmitted the article for review.');

        return back()->with('status', 'Your revised article has been submitted to the publisher.');
    }

    public function review(Request $request, Order $order, OrderArticle $article, OrderArticleWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->role === UserRole::Publisher && $order->publisher_id === $request->user()->id, 404);
        abort_unless($article->order_id === $order->id && $order->service === 'guest_post' && $order->status === 'paid', 404);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['under_review', 'revision_requested', 'approved', 'publishing', 'published'])],
            'reason' => ['nullable', 'required_if:action,revision_requested', 'string', 'max:2000'],
        ]);

        $allowedTransitions = [
            'pending_article' => ['under_review'],
            'under_review' => ['revision_requested', 'approved'],
            'revision_requested' => [],
            'approved' => ['publishing'],
            'publishing' => ['published'],
        ];
        abort_unless(in_array($validated['action'], $allowedTransitions[$article->status] ?? [], true), 409, 'That article status change is not allowed.');

        $messages = [
            'under_review' => 'The publisher started reviewing the submitted article.',
            'revision_requested' => 'The publisher requested changes: '.$validated['reason'],
            'approved' => 'The publisher approved the article.',
            'publishing' => 'The article is being published.',
            'published' => 'The article has been published.',
        ];

        $article->update([
            'status' => $validated['action'],
            'publisher_feedback' => $validated['action'] === 'revision_requested' ? $validated['reason'] : null,
            'reviewed_at' => in_array($validated['action'], ['under_review', 'revision_requested', 'approved'], true) ? now() : $article->reviewed_at,
        ]);

        $workflow->announce($article, $request->user(), $messages[$validated['action']]);
        if ($validated['action'] === 'published') {
            app(\App\Services\PaymentLedgerService::class)->releaseEarning($order);
        }

        return back()->with('status', 'Article status updated.');
    }

    public function document(Request $request, Order $order)
    {
        $this->authorizeParticipant($request, $order);
        $article = $order->article;
        abort_unless($article?->article_file_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($article->article_file_path), 404);

        if ($request->boolean('inline') && $article->article_file_mime === 'application/pdf') {
            return $disk->response($article->article_file_path, $article->article_file_name, [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ], 'inline');
        }

        return $disk->download($article->article_file_path, $article->article_file_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function image(Request $request, Order $order)
    {
        $this->authorizeParticipant($request, $order);
        $article = $order->article;
        abort_unless($article?->featured_image_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($article->featured_image_path), 404);

        return $disk->response($article->featured_image_path, null, [
            'Content-Type' => $disk->mimeType($article->featured_image_path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    private function authorizeParticipant(Request $request, Order $order): void
    {
        $user = $request->user();
        if ($user->role === UserRole::Publisher && $order->status !== 'paid') {
            abort(404);
        }

        abort_unless(
            ($user->role === UserRole::Advertiser && $order->advertiser_id === $user->id)
                || ($user->role === UserRole::Publisher && $order->publisher_id === $user->id),
            404,
        );
    }

    private function storeFiles(Request $request, Order $order, OrderArticle $article): array
    {
        $disk = Storage::disk('local');
        $stored = [];

        foreach ([
            'article_document' => ['path' => 'article_file_path', 'name' => 'article_file_name', 'mime' => 'article_file_mime'],
            'featured_image' => ['path' => 'featured_image_path'],
        ] as $input => $fields) {
            $file = $request->file($input);
            if (! $file) {
                continue;
            }

            $extension = strtolower($file->extension());
            $path = $file->storeAs(
                'guest-post-articles/'.$order->id,
                Str::uuid().'.'.$extension,
                'local',
            );
            abort_if($path === false, 500, 'The article file could not be stored.');

            if (! empty($article->{$fields['path']})) {
                $disk->delete($article->{$fields['path']});
            }
            $stored[$fields['path']] = $path;

            if (isset($fields['name'])) {
                $stored[$fields['name']] = Str::limit($file->getClientOriginalName(), 255, '');
                $stored[$fields['mime']] = $file->getMimeType();
            }
        }

        return $stored;
    }

    private function articleFields(array $validated, ArticleContentSanitizer $sanitizer): array
    {
        return [
            'article_title' => $validated['article_title'],
            'article_content' => isset($validated['article_content'])
                ? $sanitizer->sanitize($validated['article_content'])
                : null,
            'target_url' => $validated['target_url'] ?? null,
            'anchor_text' => $validated['anchor_text'] ?? null,
            'special_instructions' => $validated['special_instructions'] ?? null,
        ];
    }
}
