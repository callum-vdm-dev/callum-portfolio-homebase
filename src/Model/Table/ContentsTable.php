<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Utility\HtmlSanitizer;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Contents Model
 *
 * @method \App\Model\Entity\Content newEmptyEntity()
 * @method \App\Model\Entity\Content newEntity(array<string, mixed> $data, array<string, mixed> $options = [])
 * @method array<\App\Model\Entity\Content> newEntities(array<int, array<string, mixed>> $data, array<string, mixed> $options = [])
 * @method \App\Model\Entity\Content get(mixed $primaryKey, array<string, mixed>|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Content findOrCreate(mixed $search, ?callable $callback = null, array<string, mixed> $options = [])
 * @method \App\Model\Entity\Content patchEntity(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $data, array<string, mixed> $options = [])
 * @method array<\App\Model\Entity\Content> patchEntities(iterable<\App\Model\Entity\Content> $entities, array<int, array<string, mixed>> $data, array<string, mixed> $options = [])
 * @method \App\Model\Entity\Content|false save(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $options = [])
 * @method \App\Model\Entity\Content saveOrFail(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $options = [])
 * @method iterable<\App\Model\Entity\Content>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Content>|false saveMany(iterable<\App\Model\Entity\Content> $entities, array<string, mixed> $options = [])
 * @method iterable<\App\Model\Entity\Content>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Content> saveManyOrFail(iterable<\App\Model\Entity\Content> $entities, array<string, mixed> $options = [])
 * @method iterable<\App\Model\Entity\Content>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Content>|false deleteMany(iterable<\App\Model\Entity\Content> $entities, array<string, mixed> $options = [])
 * @method iterable<\App\Model\Entity\Content>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Content> deleteManyOrFail(iterable<\App\Model\Entity\Content> $entities, array<string, mixed> $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ContentsTable extends Table
{
    /**
     * Allowed values for the `contents.type` column.
     *
     * @var list<string>
     */
    public const ALLOWED_TYPES = [
        'text',
        'image',
        'link',
        'email',
        'file',
        'slug',
    ];

    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('contents');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('slug')
            ->maxLength('slug', 255)
            ->requirePresence('slug', 'create')
            ->notEmptyString('slug');

        $validator
            ->scalar('title')
            ->maxLength('title', 255)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

        $validator
            ->scalar('type')
            ->maxLength('type', 50)
            ->notEmptyString('type')
            ->inList('type', self::ALLOWED_TYPES, 'Invalid content type.');

        $validator
            ->scalar('content')
            ->allowEmptyString('content')
            ->add('content', 'validLink', [
                'rule' => static function (mixed $value): bool {
                    if ($value === null || $value === '') {
                        return true;
                    }

                    return is_string($value) && HtmlSanitizer::isValidHttpUrl($value);
                },
                'on' => static fn(array $context): bool => ($context['data']['type'] ?? null) === 'link',
                'message' => 'Link content must be a valid http or https URL.',
            ])
            ->add('content', 'validEmail', [
                'rule' => static function (mixed $value): bool {
                    if ($value === null || $value === '') {
                        return true;
                    }

                    return is_string($value) && filter_var(trim($value), FILTER_VALIDATE_EMAIL) !== false;
                },
                'on' => static fn(array $context): bool => ($context['data']['type'] ?? null) === 'email',
                'message' => 'Email content must be a valid email address.',
            ])
            ->add('content', 'validSlug', [
                'rule' => static function (mixed $value): bool {
                    if ($value === null || $value === '') {
                        return true;
                    }

                    return is_string($value) && (bool)preg_match('/^[a-z0-9-]+$/', $value);
                },
                'on' => static fn(array $context): bool => ($context['data']['type'] ?? null) === 'slug',
                'message' => 'Slug content may only contain lowercase letters, numbers, and hyphens.',
            ]);

        return $validator;
    }

    /**
     * Ensure type-conditional validation runs when patching an existing Content
     * entity even if `type` is omitted from the submitted form data.
     *
     * @param \Cake\Datasource\EntityInterface $entity Entity to patch.
     * @param array<string, mixed> $data Submitted data.
     * @param array<string, mixed> $options Marshalling options.
     * @return \Cake\Datasource\EntityInterface
     */
    public function patchEntity(EntityInterface $entity, array $data, array $options = []): EntityInterface
    {
        if (!array_key_exists('type', $data)) {
            $entityType = $entity->get('type');
            if (is_string($entityType) && $entityType !== '') {
                $data['type'] = $entityType;
                if (!isset($options['accessibleFields']) || !array_key_exists('type', $options['accessibleFields'])) {
                    $options['accessibleFields']['type'] = false;
                }
            }
        }

        return parent::patchEntity($entity, $data, $options);
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(
            static function (EntityInterface $entity): bool {
                $type = $entity->get('type');
                if ($type === null || $type === '') {
                    return true;
                }

                return is_string($type) && in_array($type, self::ALLOWED_TYPES, true);
            },
            'validType',
            [
                'errorField' => 'type',
                'message' => 'Invalid content type.',
            ],
        );

        $rules->add(
            static function (EntityInterface $entity): bool {
                if ($entity->get('type') !== 'link') {
                    return true;
                }
                $content = $entity->get('content');
                if ($content === null || $content === '') {
                    return true;
                }

                return is_string($content) && HtmlSanitizer::isValidHttpUrl($content);
            },
            'validLink',
            [
                'errorField' => 'content',
                'message' => 'Link content must be a valid http or https URL.',
            ],
        );

        $rules->add(
            static function (EntityInterface $entity): bool {
                if ($entity->get('type') !== 'email') {
                    return true;
                }
                $content = $entity->get('content');
                if ($content === null || $content === '') {
                    return true;
                }

                return is_string($content) && filter_var(trim($content), FILTER_VALIDATE_EMAIL) !== false;
            },
            'validEmail',
            [
                'errorField' => 'content',
                'message' => 'Email content must be a valid email address.',
            ],
        );

        $rules->add(
            static function (EntityInterface $entity): bool {
                if ($entity->get('type') !== 'slug') {
                    return true;
                }
                $content = $entity->get('content');
                if ($content === null || $content === '') {
                    return true;
                }

                return is_string($content) && (bool)preg_match('/^[a-z0-9-]+$/', $content);
            },
            'validSlug',
            [
                'errorField' => 'content',
                'message' => 'Slug content may only contain lowercase letters, numbers, and hyphens.',
            ],
        );

        return $rules;
    }

    /**
     * Sanitize rich-text HTML content before saving.
     *
     * @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event The beforeSave event.
     * @param \Cake\Datasource\EntityInterface $entity The entity being saved.
     * @param \ArrayObject<string, mixed> $options Save options.
     * @return void
     */
    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $type = $entity->get('type');
        $content = $entity->get('content');

        if (($type === 'text' || $type === null) && is_string($content)) {
            $entity->set('content', HtmlSanitizer::sanitizeHtml($content));
        }
    }
}
