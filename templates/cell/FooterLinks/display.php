<?php
/**
 * @var array<string, mixed> $footerContents
 */

use App\Utility\HtmlSanitizer;

$githubUrl = HtmlSanitizer::sanitizeUrl(strip_tags((string)($footerContents['GitHub'] ?? '')));
$linkedinUrl = HtmlSanitizer::sanitizeUrl(strip_tags((string)($footerContents['LinkedIn'] ?? '')));
$email = trim(strip_tags((string)($footerContents['Email'] ?? '')));
$copyright = trim(strip_tags((string)($footerContents['copyright'] ?? '')));
?>
<ul class="icons">
    <?php if ($githubUrl !== ''): ?>
        <li>
            <a href="<?= h($githubUrl) ?>" class="icon brands alt fa-github" target="_blank" rel="noopener noreferrer">
                <span class="label">GitHub</span>
            </a>
        </li>
    <?php endif; ?>

    <?php if ($linkedinUrl !== ''): ?>
        <li>
            <a href="<?= h($linkedinUrl) ?>" class="icon brands alt fa-linkedin" target="_blank" rel="noopener noreferrer">
                <span class="label">LinkedIn</span>
            </a>
        </li>
    <?php endif; ?>

    <?php if ($email !== ''): ?>
        <li>
            <a href="mailto:<?= h($email) ?>" class="icon solid alt fa-envelope">
                <span class="label">Email</span>
            </a>
        </li>
    <?php endif; ?>
</ul>

<ul class="copyright">
    <?php if ($copyright !== ''): ?>
        <li>&copy; <?= h($copyright) ?></li>
    <?php endif; ?>
    <li>Design: <a href="https://html5up.net" target="_blank" rel="noopener noreferrer">HTML5 UP</a></li>
</ul>
