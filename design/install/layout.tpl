<!DOCTYPE html>
<html lang="{locale}" class="{{layout_class}}">
<head>
    <meta charset="UTF-8">
    {locale-head}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Launch Studio</title>
    <link rel="stylesheet" href="/design/i18n/fontawesome.min.css?v=6.5.2">
    <link rel="stylesheet" href="/design/i18n/fonts.css?v=1">
    <link rel="stylesheet" href="/design/install/css/launch-studio.css?v={{asset_version}}">
</head>
<body>
    <div class="launch-shell">
        <aside class="launch-sidebar">
            <a class="launch-brand" href="/">
                <span class="launch-brand-mark"><i class="fas fa-layer-group"></i></span>
                <span>Launch Studio</span>
            </a>

            {{navigation}}
            {language-switch}
        </aside>
        {{content}}
    </div>
    {{script}}
</body>
</html>
