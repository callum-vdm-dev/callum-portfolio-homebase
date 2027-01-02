<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Admin Dashboard</title>

    <link rel="icon" href="<?= $this->Url->build('/images/favicon.ico') ?>" sizes="32x32">

    <?= $this->Html->css('admin/styles.css') ?>

    <!-- Include Quill stylesheet -->
    <link href="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.css" rel="stylesheet" integrity="sha384-n8MVd4RsNIU0tAv4ct0nTaAbDJwPJzDEaqSD1odI+WdtXRGWt2kTvGFasHpSy3SV" crossorigin="anonymous" />
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet" integrity="sha384-ecIckRi4QlKYya/FQUbBUjS4qp65jF/J87Guw5uzTbO1C1Jfa/6kYmd6dXUF6D7i" crossorigin="anonymous" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css" rel="stylesheet" integrity="sha384-oaMLBGEzBOJx3UHwac0cVndtX5fxGQIfnAeFZ35RTgqPcYlbprH9o9PUV/F8Le07" crossorigin="anonymous" />


    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" integrity="sha384-QM3vQ1ro1SUguF26PKxC17ZxibTi/ixpgL9NRL5/RHw1AmA0pfSeGCh6k+uqbyzJ" crossorigin="anonymous"></script>
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')); ?>

    <!--for the quill rich text editor-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js" integrity="sha384-F/bZzf7p3Joyp5psL90p/p89AZJsndkSoGwRpXcZhleCWhd8SnRuoYo4d0yirjJp" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.js" integrity="sha384-XjKyOOlGwcjNTAIQHIpgOno0Hl1YQqzUOEleOLALmuqehneUG+vnGctmUb0ZY0l8" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js" integrity="sha384-utBUCeG4SYaCm4m7GQZYr8Hy8Fpy3V4KGjBZaf4WTKOcwhCYpt/0PfeEe3HNlwx8" crossorigin="anonymous"></script>
</head>
<body class="sb-nav-fixed">
<nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark">
    <!-- Navbar Brand-->
    <a class="navbar-brand ps-3" href="<?= $this->Url->build('/') ?>">My Portfolio</a>
    <!-- Sidebar Toggle-->
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle" href="#!"><i class="fas fa-bars"></i></button>
    <!-- Navbar Search-->
<!--    <form class="d-none d-md-inline-block form-inline ms-auto me-0 me-md-3 my-2 my-md-0">-->
<!--        <div class="input-group">-->
<!--            <input class="form-control" type="text" placeholder="Search for..." aria-label="Search for..." aria-describedby="btnNavbarSearch" />-->
<!--            <button class="btn btn-primary" id="btnNavbarSearch" type="button"><i class="fas fa-search"></i></button>-->
<!--        </div>-->
<!--    </form>-->
    <!-- Navbar-->
    <ul class="navbar-nav ms-auto ms-md-0 me-3 me-lg-4">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" id="navbarDropdown" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-user fa-fw"></i></a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                <li>
                    <a class="dropdown-item d-flex justify-content-between align-items-center" href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'changePassword']) ?>">
                        Change Password
                        <i class="fa-solid fa-key"></i>
                    </a>
                </li>
                <li><hr class="dropdown-divider" /></li>
                <li><?= $this->Form->postLink(__('Logout'), ['controller' => 'Users', 'action' => 'logout'], ['class' => 'dropdown-item']) ?></li>
            </ul>
        </li>
    </ul>
</nav>
<div id="layoutSidenav">
    <div id="layoutSidenav_nav">
        <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
            <div class="sb-sidenav-menu">
                <div class="nav">
                    <div class="sb-sidenav-menu-heading">Home</div>
                    <a class="nav-link" href="<?= $this->Url->build('/admin') ?>">
                        <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt"></i></div>
                        Dashboard
                    </a>
<!--                    <div class="sb-sidenav-menu-heading">Blog</div>-->
<!--                    <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseLayouts" aria-expanded="false" aria-controls="collapseLayouts">-->
<!--                        <div class="sb-nav-link-icon"><i class="fas fa-columns"></i></div>-->
<!--                        Layouts-->
<!--                        <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>-->
<!--                    </a>-->
<!--                    <div class="collapse" id="collapseLayouts" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">-->
<!--                        <nav class="sb-sidenav-menu-nested nav">-->
<!--                            <a class="nav-link" href="layout-static.html">Static Navigation</a>-->
<!--                            <a class="nav-link" href="layout-sidenav-light.html">Light Sidenav</a>-->
<!--                        </nav>-->
<!--                    </div>-->
<!--                    <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapsePages" aria-expanded="false" aria-controls="collapsePages">-->
<!--                        <div class="sb-nav-link-icon"><i class="fas fa-book-open"></i></div>-->
<!--                        Pages-->
<!--                        <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>-->
<!--                    </a>-->
<!--                    <div class="collapse" id="collapsePages" aria-labelledby="headingTwo" data-bs-parent="#sidenavAccordion">-->
<!--                        <nav class="sb-sidenav-menu-nested nav accordion" id="sidenavAccordionPages">-->
<!--                            <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#pagesCollapseAuth" aria-expanded="false" aria-controls="pagesCollapseAuth">-->
<!--                                Authentication-->
<!--                                <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>-->
<!--                            </a>-->
<!--                            <div class="collapse" id="pagesCollapseAuth" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordionPages">-->
<!--                                <nav class="sb-sidenav-menu-nested nav">-->
<!--                                    <a class="nav-link" href="login.html">Login</a>-->
<!--                                    <a class="nav-link" href="register.html">Register</a>-->
<!--                                    <a class="nav-link" href="password.html">Forgot Password</a>-->
<!--                                </nav>-->
<!--                            </div>-->
<!--                            <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#pagesCollapseError" aria-expanded="false" aria-controls="pagesCollapseError">-->
<!--                                Error-->
<!--                                <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>-->
<!--                            </a>-->
<!--                            <div class="collapse" id="pagesCollapseError" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordionPages">-->
<!--                                <nav class="sb-sidenav-menu-nested nav">-->
<!--                                    <a class="nav-link" href="401.html">401 Page</a>-->
<!--                                    <a class="nav-link" href="404.html">404 Page</a>-->
<!--                                    <a class="nav-link" href="500.html">500 Page</a>-->
<!--                                </nav>-->
<!--                            </div>-->
<!--                        </nav>-->
<!--                    </div>-->

<!--                    Blog Posts-->
                    <div class="sb-sidenav-menu-heading">Blog</div>
                    <a class="nav-link" href="<?= $this->Url->build(['controller' => 'Posts', 'action' => 'add']) ?>">
                        <div class="sb-nav-link-icon"><i class="fa-solid fa-pen-to-square"></i></div>
                        New Post
                    </a>
                    <a class="nav-link" href="<?= $this->Url->build(['controller' => 'Posts', 'action' => 'index']) ?>">
                        <div class="sb-nav-link-icon"><i class="fa-regular fa-rectangle-list"></i></div>
                        All Posts
                    </a>

<!--                    Projects-->
                    <div class="sb-sidenav-menu-heading">Projects</div>
                    <a class="nav-link" href="<?= $this->Url->build(['controller' => 'Projects', 'action' => 'add']) ?>">
                        <div class="sb-nav-link-icon"><i class="fa-solid fa-hammer"></i></div>
                        New Project
                    </a>
                    <a class="nav-link" href="<?= $this->Url->build(['controller' => 'Projects', 'action' => 'index']) ?>">
                        <div class="sb-nav-link-icon"><i class="fa-solid fa-briefcase"></i></div>
                        All Projects
                    </a>

                    <!--                    Content Management-->
                    <div class="sb-sidenav-menu-heading">Content Management</div>
                    <a class="nav-link" href="<?= $this->Url->build(['controller' => 'Contents', 'action' => 'index']) ?>">
                        <div class="sb-nav-link-icon"><i class="fa-solid fa-house"></i></div>
                        Manage Pages
                    </a>

                    <!--                    Accounts-->
                    <div class="sb-sidenav-menu-heading">Accounts</div>
                    <a class="nav-link" href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'index']) ?>">
                        <div class="sb-nav-link-icon"><i class="fa-solid fa-user"></i></div>
                        View Users
                    </a>
                    <a class="nav-link" href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'changePassword']) ?>">
                        <div class="sb-nav-link-icon"><i class="fa-solid fa-key"></i></div>
                        Change Password
                    </a>

                </div>
            </div>
            <div class="sb-sidenav-footer">
                <div class="small">Logged in as:</div>
                <?= h(trim((string)($this->request->getAttribute('identity')?->get('name') ?? '')) ?: 'Admin') ?>
            </div>
        </nav>
    </div>
    <div id="layoutSidenav_content">
        <main>
            <?php $flashHtml = $this->Flash->render(); ?>
            <?php if ($flashHtml): ?>
                <div class="container-fluid px-4 mt-3">
                    <?= $flashHtml ?>
                </div>
            <?php endif; ?>
            <?= $this->fetch('content') ?>
        </main>
    </div>
</div>
<?= $this->fetch('postLink') ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
<?= $this->Html->script('admin/scripts.js') ?>
<?= $this->fetch('script') ?>

</body>
</html>
