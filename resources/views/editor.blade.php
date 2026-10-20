<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Editor</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @viteReactRefresh
        @vite(['resources/css/editor.css', 'resources/js/editor.tsx', "resources/js/editor/pages/{$page['component']}.tsx"])
        <x-inertia::head />
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
