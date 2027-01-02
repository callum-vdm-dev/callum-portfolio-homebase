<!DOCTYPE HTML>
<!--
	Photon by HTML5 UP
	html5up.net | @ajlkn
	Free for personal and commercial use under the CCA 3.0 license (html5up.net/license)
-->
<html lang="en">
<head>
    <title><?= h($pageTitle ?? 'My Portfolio') ?> | My Portfolio</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <?= $this->fetch('meta') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">

    <link rel="icon" href="<?= $this->Url->build('/images/favicon.ico') ?>" sizes="32x32">

    <noscript>
        <?= $this->Html->css('public-facing/noscript.css') ?>
    </noscript>
    <?= $this->Html->css('public-facing/main.css') ?>
    <?= $this->Html->css('public-facing/lists.css') ?>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css" rel="stylesheet" integrity="sha384-oaMLBGEzBOJx3UHwac0cVndtX5fxGQIfnAeFZ35RTgqPcYlbprH9o9PUV/F8Le07" crossorigin="anonymous" />
    <link href="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.css" rel="stylesheet" integrity="sha384-n8MVd4RsNIU0tAv4ct0nTaAbDJwPJzDEaqSD1odI+WdtXRGWt2kTvGFasHpSy3SV" crossorigin="anonymous" />
</head>
<body class="is-preload" id="test">
<!-- Nav -->
<nav id="nav" class="custom-navbar">
    <div class="navbar-container">
        <button class="navbar-toggle" aria-label="Toggle navigation">
            <span class="visually-hidden">Toggle navigation</span>
            <i class="fas fa-bars"></i>
        </button>
        <ul class="navbar-menu">
            <li><a href="<?= $this->Url->build('/') ?>">Home</a></li>
            <li><a href="<?= $this->Url->build('/projects') ?>">Projects</a></li>
            <li><a href="<?= $this->Url->build('/blog') ?>">Blog</a></li>
            <li class="break"><a href="#custom-section" class="scroll-to-contact" data-home-url="<?= h($this->Url->build('/')) ?>">Reach Out</a></li>
        </ul>
    </div>
</nav>



<?= $this->fetch('content') ?>

<!-- Footer -->
<section id="footer">
    <?= $this->cell('FooterLinks::display') ?>
</section>
<?= $this->element('scroll_to_top') ?>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

<!-- Scripts -->
<?= $this->Html->script('public-facing/jquery.min.js') ?>
<?= $this->Html->script('public-facing/jquery.scrolly.min.js') ?>
<?= $this->Html->script('public-facing/browser.min.js') ?>
<?= $this->Html->script('public-facing/breakpoints.min.js') ?>
<?= $this->Html->script('public-facing/util.js') ?>
<?= $this->Html->script('public-facing/main.js') ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js" integrity="sha384-F/bZzf7p3Joyp5psL90p/p89AZJsndkSoGwRpXcZhleCWhd8SnRuoYo4d0yirjJp" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.js" integrity="sha384-XjKyOOlGwcjNTAIQHIpgOno0Hl1YQqzUOEleOLALmuqehneUG+vnGctmUb0ZY0l8" crossorigin="anonymous"></script>
<?= $this->Html->script('public-facing/site.js') ?>
<?= $this->fetch('script') ?>

</body>
</html>
