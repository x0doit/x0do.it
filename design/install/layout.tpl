<!DOCTYPE html>
<html lang="{locale}" class="{{layout_class}}">
<head>
    <meta charset="UTF-8">
    {locale-head}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Launch Studio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@500;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
