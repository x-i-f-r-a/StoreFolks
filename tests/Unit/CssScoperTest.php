<?php

use App\Packages\CssScoper;

function scoped(string $css, ?CssScoper &$s = null): string
{
    $s = new CssScoper;

    return $s->scope($css, '.sfb-t');
}

test('every rule is fenced inside the scope', function () {
    expect(scoped('.a, .b > p { color: red } h1::before { content: "x" }'))
        ->toBe('.sfb-t .a,.sfb-t .b > p{color:red;}.sfb-t h1::before{content:"x";}');
});

test('html body and root become the scope itself', function () {
    expect(scoped('body { margin: 0 } html, :root { --c: #fff } body.dark .x { color: #000 } html body p { margin: 0 }'))
        ->toBe('.sfb-t{margin:0;}.sfb-t,.sfb-t{--c:#fff;}.sfb-t.dark .x{color:#000;}.sfb-t body p{margin:0;}');
});

test('media and supports rules are scoped inside, others are dropped', function () {
    $css = scoped('@import url(https://evil.test/a.css); @charset "utf-8"; @media (min-width: 600px) { .a { color: red } } @page { margin: 0 } @container x (min-width: 1px) { .b { color: red } }', $s);

    expect($css)->toBe('@media (min-width: 600px){.sfb-t .a{color:red;}}')->and($s->dropped)->not->toBeEmpty();
});

test('outside addresses, scripts hooks and fixed positioning are dropped', function () {
    $css = scoped('.a { background: url(https://evil.test/x.png); color: red; width: expression(alert(1)); behavior: url(x.htc); position: fixed; top: 0 } .b { background: url(//evil.test/x) }', $s);

    expect($css)->toBe('.sfb-t .a{color:red;top:0;}')->and($css)->not->toContain('evil');
});

test('our own files are rewritten and escapes out of the folder are refused', function () {
    $css = scoped('.a { background: url("assets/img/bg.jpg") } .b { background: url(../../secret.png) } @font-face { font-family: F; src: url(fonts/f.woff2) format("woff2") }');

    expect($css)->toContain('.sfb-t .a{background:url(@asset/img/bg.jpg);}')->not->toContain('secret')->toContain('@font-face{font-family:F;src:url(@asset/fonts/f.woff2) format("woff2");}');
});

test('small inline images are kept', function () {
    expect(scoped('.a { background: url("data:image/svg+xml;utf8,<svg xmlns=%27http://www.w3.org/2000/svg%27/>") }'))->toContain('data:image/svg+xml');
    expect(scoped('.a { background: url(data:text/html;base64,AAAA) }'))->toBe('');
});

test('keyframes are renamed per scope and their users follow', function () {
    expect(scoped('@keyframes spin { from { transform: rotate(0) } to { transform: rotate(360deg) } } .a { animation: spin 1s linear infinite }'))
        ->toBe('@keyframes sfb-t-spin{from{transform:rotate(0);}to{transform:rotate(360deg);}}.sfb-t .a{animation:sfb-t-spin 1s linear infinite;}');
});

test('z-index is capped and comments and odd selectors are handled', function () {
    expect(scoped('/* hi */ .a { z-index: 99999 } .b { z-index: 5 } .c\\:d { color: red } a[href="}"] { color: red }'))
        ->toContain('.sfb-t .a{z-index:100;}')->toContain('.sfb-t .b{z-index:5;}')->not->toContain('\\');
});

test('broken css never throws or escapes', function () {
    foreach (['}}}{{{', '.a {', '.a { color: red', '@media { .a { color: red }', 'a{b', str_repeat('{', 5000), '.a{background:url(}'] as $bad) {
        expect(scoped($bad))->toBeString();
    }
});

test('icon fonts keep working: escaped font names and content codes survive', function () {
    $css = scoped('@font-face{font-family:Font Awesome\ 5 Free;src:url(webfonts/a.woff2)} .fa-leaf:before{content:"\f06c"}');

    expect($css)->toContain('font-family:Font Awesome\ 5 Free')->toContain('content:"\f06c"');
});

test('loading from outside by another route is refused too', function () {
    expect(scoped('.a{background:image-set("https://evil.test/a.png" 1x)} .b{background:url(\68ttps://evil.test/x)} .c{content:src("https://evil.test/x")}'))->toBe('');
});
