<?php

namespace Tests\Feature;

use Tests\TestCase;

class TweetCommentViewTest extends TestCase
{
    public function test_deep_replies_render_with_unique_reply_targets_and_escaped_text()
    {
        $leaf = $this->comment(103, '<script>alert("test")</script>');
        $child = $this->comment(102, 'پاسخ دوم', [$leaf]);
        $root = $this->comment(101, 'کامنت اصلی', [$child]);

        $html = view('frontend.dashboard.partials.tweet-comment', [
            'reply' => $root,
            'depth' => 0,
        ])->render();

        $this->assertSame(1, substr_count($html, 'id="replies-of-101"'));
        foreach ([101, 102, 103] as $id) {
            $this->assertStringContainsString('data-comment-id="'.$id.'"', $html);
        }
        $this->assertStringContainsString('data-target="nested-101"', $html);
        $this->assertStringContainsString('پاسخ دوم', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertSame(3, substr_count($html, 'cm-reply-btn--header reply-trigger-btn'));
        $this->assertSame(3, substr_count($html, 'cm-reply-btn--footer reply-trigger-btn'));
    }

    private function comment($id, $text, array $children = [])
    {
        return new class($id, $text, $children) {
            public $id;
            public $content;
            public $replies;
            public $user;
            public $created_at = '2026-09-01 12:00:00';

            public function __construct($id, $text, $children)
            {
                $this->id = $id;
                $this->content = ['text' => $text];
                $this->replies = collect($children);
                $this->user = new class {
                    public $id = 42;
                    public $username = 'test-user';
                    public function url() { return '/@test-user'; }
                    public function avatar() { return '/assets/img/default.jpg'; }
                    public function tickIcon(): string { return ''; }
                    public function displayName() { return 'کاربر آزمایشی'; }
                };
            }

            public function getMorphClass() { return 'Tweet'; }
            public function likes()
            {
                return new class {
                    public function where($key, $value) { return $this; }
                    public function count() { return 0; }
                };
            }
        };
    }
}
