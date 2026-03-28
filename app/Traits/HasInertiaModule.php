<?php

namespace App\Traits;

use Inertia\Inertia;

trait HasInertiaModule
{
    protected string $moduleName = '';
    protected string $page = 'Index';

    /**
     * Render Inertia page for module
     */
    protected function inertia($page = null, array $props = [])
    {
        $page = $page ?? $this->page;

        return Inertia::render("{$page}", $props);
    }

    /**
     * Create frontend Pages folder + Index.tsx if not exists
     */
    public static function generateInertiaStructure(string $moduleName)
    {
        $pagesPath = base_path("resources/js/Pages/{$moduleName}");

        if (!is_dir($pagesPath)) {
            mkdir($pagesPath, 0755, true);
        }

        $indexFile = "{$pagesPath}/Index.tsx";

        if (!file_exists($indexFile)) {
            $reactPage = <<<JS
                import React from 'react';
                import { Head } from '@inertiajs/react';

                export default function Index() {
                    return (
                        <>
                            <Head title="{$moduleName} Module" />
                            <div style={{ padding: 20 }}>
                                <h1>{$moduleName} Module Loaded Successfully</h1>
                            </div>
                        </>
                    );
                }
                JS;

            file_put_contents($indexFile, $reactPage);
        }
    }
}
