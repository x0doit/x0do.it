<!DOCTYPE html>
<html lang="{locale}">
<head>
    <title>{title}</title>
    <meta charset="UTF-8">
    {locale-head}
    <meta name="description" content="{description}">
    <meta name="keywords" content="{keywords}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" href="{favicon-url}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{cpanel-theme}/css/cpanel.css?v={cpanel-css-version}">
</head>
<body>
    <main class="cpanel-page">
        {content}
    </main>
    <div class="cpanel-toast" id="cpanel-toast" aria-live="polite" aria-atomic="true"></div>
    <script src="{cpanel-theme}/js/cpanel.js?v={cpanel-js-version}"></script>
</body>
</html>
