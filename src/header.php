<!DOCTYPE html>
<html lang="ja" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Study Abroad in Salzburg</title>
  <link href="https://fonts.googleapis.com/css2?family=Italiana&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <style type="text/tailwindcss">
    @theme {
      --font-display: "Italiana", serif;
      --color-brown: #463f3a;
      --color-beige: #e8dccd;
      --color-cream: #fffdfa;
      --color-line: #5b7fa6;
    }
  </style>
</head>
<body id="top" class="bg-beige text-brown">
<?php if (empty($hideNav)): ?>
<header class="fixed top-0 inset-x-0 z-20 bg-brown text-white">
  <nav class="max-w-2xl mx-auto flex justify-around py-4 font-display text-lg">
    <a href="/#diary">Diary</a>
    <a href="/#article">Article</a>
    <a href="/#travel">Trips</a>
    <a href="/#countries">Countries</a>
  </nav>
</header>
<?php endif; ?>