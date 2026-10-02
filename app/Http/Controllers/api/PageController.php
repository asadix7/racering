<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function index(string $slug)
    {
        $page = Page::where('publish', 1)
            ->where('slug', $slug)
            ->first();

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => 'Page not found',
            ], 404);
        }

        // Count visits
        visits($page)->seconds(60)->increment();

        // Prepare sections
        $sections = isJson($page->content)
            ? collect(json_decode($page->content, true))
            : collect([
                [
                    'title'   => $page->title,
                    'content' => $page->content,
                ],
            ]);

        // Custom page (shortcodes)
        if ($page->is_custom) {
            $renderedContent = '';

            foreach ($sections as $section) {
                $renderedContent .= doShortCodes($section['content'] ?? '');
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'type'    => 'custom',
                    'page'    => [
                        'id'    => $page->id,
                        'title' => $page->title,
                        'slug'  => $page->slug,
                    ],
                    'content' => $renderedContent,
                ],
            ]);
        }

        // Normal page
        $importantPages = visits(Page::class)
            ->top(8, [
                ['id', '<>', $page->id],
                ['publish', '=', 1],
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'type' => 'default',
                'page' => [
                    'id'          => $page->id,
                    'title'       => $page->title,
                    'slug'        => $page->slug,
                    'description' => $page->description ?? null,
                ],
                'sections'        => $sections,
                'importantPages' => $importantPages,
            ],
        ]);
    }

}
