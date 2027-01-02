<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ContentsFixture
 */
class ContentsFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            [
                'id' => 1,
                'slug' => 'homepage',
                'title' => 'hero_title',
                'content' => 'Welcome to My Portfolio',
                'modified' => '2025-07-16 00:38:31',
                'type' => 'text',
            ],
            [
                'id' => 2,
                'slug' => 'homepage',
                'title' => 'hero_text',
                'content' => 'Have a look at what I am working on and projects I have completed.',
                'modified' => '2025-06-19 04:07:46',
                'type' => 'text',
            ],
            [
                'id' => 3,
                'slug' => 'homepage',
                'title' => 'hero_button_text',
                'content' => 'Check it out!',
                'modified' => '2025-06-19 04:11:10',
                'type' => 'text',
            ],
            [
                'id' => 4,
                'slug' => 'homepage',
                'title' => 'about_title',
                'content' => 'About Me',
                'modified' => '2025-06-19 04:14:36',
                'type' => 'text',
            ],
            [
                'id' => 5,
                'slug' => 'homepage',
                'title' => 'about_text',
                'content' => 'A little something about myself.',
                'modified' => '2025-06-19 04:17:59',
                'type' => 'text',
            ],
            [
                'id' => 6,
                'slug' => 'homepage',
                'title' => 'projects_title',
                'content' => 'Featured Projects',
                'modified' => '2025-06-19 04:19:41',
                'type' => 'text',
            ],
            [
                'id' => 7,
                'slug' => 'homepage',
                'title' => 'blog_title',
                'content' => 'Latest Blog Posts',
                'modified' => '2025-06-19 04:40:22',
                'type' => 'text',
            ],
            [
                'id' => 8,
                'slug' => 'footer',
                'title' => 'GitHub',
                'content' => 'https://github.com/example',
                'modified' => '2025-07-16 00:47:09',
                'type' => 'link',
            ],
            [
                'id' => 9,
                'slug' => 'footer',
                'title' => 'LinkedIn',
                'content' => 'https://linkedin.com/in/example',
                'modified' => '2025-07-17 19:57:41',
                'type' => 'link',
            ],
            [
                'id' => 10,
                'slug' => 'footer',
                'title' => 'Email',
                'content' => 'example@example.com',
                'modified' => '2025-07-16 00:49:39',
                'type' => 'email',
            ],
            [
                'id' => 11,
                'slug' => 'footer',
                'title' => 'copyright',
                'content' => '2025 Example Portfolio',
                'modified' => '2025-07-15 15:56:03',
                'type' => 'text',
            ],
        ];
        parent::init();
    }
}
