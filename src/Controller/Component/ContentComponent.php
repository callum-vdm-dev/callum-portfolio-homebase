<?php
declare(strict_types=1);

namespace App\Controller\Component;

use App\Utility\HtmlSanitizer;
use Cake\Controller\Component;

/**
 * Prepares CMS content collections keyed by section title.
 */
class ContentComponent extends Component
{
    /**
     * Prepare contents array from a collection, sanitizing rich-text HTML blocks.
     *
     * @param iterable<\Cake\Datasource\EntityInterface> $collection Content entities.
     * @return array<string, mixed>
     */
    public function prepareContents(iterable $collection): array
    {
        $contents = [];
        foreach ($collection as $item) {
            $value = $item->get('content');
            $type = $item->get('type');
            if (($type === 'text' || $type === null) && is_string($value)) {
                $value = HtmlSanitizer::sanitizeHtml($value);
            }
            $contents[(string)$item->get('title')] = $value;
        }

        return $contents;
    }
}
