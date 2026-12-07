<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#203c62">
    <title>{{ $heading }} — Maestro Travel</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f8f8f2;color:#172b47;font:16px/1.65 Arial,sans-serif}a{color:inherit}a:focus-visible{outline:3px solid #b18100;outline-offset:4px}.page{min-height:100vh;display:flex;flex-direction:column}.header{border-bottom:1px solid #dedfd6;padding:25px 0}.container{width:min(1100px,calc(100% - 48px));margin:auto}.logo{display:inline-block;color:#203c72;font-size:23px;font-weight:700;letter-spacing:.02em;text-decoration:none}.logo span{font-size:15px;font-weight:400;color:#9a7725}.main{flex:1;display:flex;align-items:center;padding:72px 0}.content{max-width:690px}.eyebrow{font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#746132;margin:0 0 22px}.content h1{font:400 clamp(40px,7vw,68px)/1.1 Georgia,serif;letter-spacing:-.03em;margin:0 0 24px}.content p{font-size:17px;color:#526176;margin:0 0 30px;max-width:36rem}.actions{display:flex;flex-wrap:wrap;gap:12px}.button{display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:12px 22px;background:#203c62;color:#fff;border:1px solid #203c62;border-radius:3px;font-weight:700;text-decoration:none}.button:hover{background:#152c57}.button.secondary{background:transparent;color:#203c62;border-color:#aab8c7}.button.secondary:hover{background:#e9edf2}.footer{border-top:1px solid #dedfd6;padding:22px 0;font-size:13px;color:#526176}@media(max-width:480px){.container{width:calc(100% - 36px)}.main{padding:54px 0}.actions{flex-direction:column;align-items:stretch}.button{width:100%}}
    </style>
</head>
<body><div class="page">
    <header class="header"><div class="container"><a class="logo" href="/" aria-label="Maestro Travel — početna">MAESTRO <span>travel</span></a></div></header>
    <main class="main"><div class="container"><div class="content">
        <p class="eyebrow">Maestro Travel · Orašje</p>
        <h1>{{ $heading }}</h1>
        <p>{{ $message }}</p>
        <div class="actions"><a class="button" href="">Pokušajte ponovno</a><a class="button secondary" href="tel:{{ config('contact.business_number') }}">Nazovite {{ config('contact.business_display') }}</a></div>
    </div></div></main>
    <footer class="footer"><div class="container">Maestro Travel · Orašje</div></footer>
</div></body>
</html>
