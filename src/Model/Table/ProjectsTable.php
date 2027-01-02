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
 * Projects Model
 *
 * @property \App\Model\Table\UsersTable $Users
 * @property \App\Model\Table\PostsTable $Posts
 * @method \App\Model\Entity\Project newEmptyEntity()
 * @method \App\Model\Entity\Project newEntity(array<string, mixed> $data, array<string, mixed> $options = [])
 * @method array<\App\Model\Entity\Project> newEntities(array<int, array<string, mixed>> $data, array<string, mixed> $options = [])
 * @method \App\Model\Entity\Project get(mixed $primaryKey, array<string, mixed>|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Project findOrCreate(mixed $search, ?callable $callback = null, array<string, mixed> $options = [])
 * @method \App\Model\Entity\Project patchEntity(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $data, array<string, mixed> $options = [])
 * @method array<\App\Model\Entity\Project> patchEntities(iterable<\App\Model\Entity\Project> $entities, array<int, array<string, mixed>> $data, array<string, mixed> $options = [])
 * @method \App\Model\Entity\Project|false save(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $options = [])
 * @method \App\Model\Entity\Project saveOrFail(\Cake\Datasource\EntityInterface $entity, array<string, mixed> $options = [])
 * @method iterable<\App\Model\Entity\Project>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Project>|false saveMany(iterable<\App\Model\Entity\Project> $entities, array<string, mixed> $options = [])
 * @method iterable<\App\Model\Entity\Project>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Project> saveManyOrFail(iterable<\App\Model\Entity\Project> $entities, array<string, mixed> $options = [])
 * @method iterable<\App\Model\Entity\Project>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Project>|false deleteMany(iterable<\App\Model\Entity\Project> $entities, array<string, mixed> $options = [])
 * @method iterable<\App\Model\Entity\Project>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Project> deleteManyOrFail(iterable<\App\Model\Entity\Project> $entities, array<string, mixed> $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ProjectsTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('projects');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
        ]);
        $this->hasMany('Posts', [
            'foreignKey' => 'project_id',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $httpUrlRule = static function (mixed $value): bool {
            if ($value === null || $value === '') {
                return true;
            }

            return is_string($value) && HtmlSanitizer::isValidHttpUrl($value);
        };

        $validator
            ->scalar('title')
            ->maxLength('title', 255)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

        $validator
            ->scalar('slug')
            ->maxLength('slug', 255)
            ->requirePresence('slug', 'create')
            ->notEmptyString('slug')
            ->add('slug', 'slug-format', [
                'rule' => static fn(string $value): bool => (bool)preg_match('/^[a-z0-9-]+$/', $value),
                'message' => 'Slugs may only contain lowercase letters, numbers and hyphens.',
            ])
            ->add('slug', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('overview')
            ->allowEmptyString('overview');

        $validator
            ->scalar('github_url')
            ->maxLength('github_url', 255)
            ->allowEmptyString('github_url')
            ->add('github_url', 'http-url', [
                'rule' => $httpUrlRule,
                'message' => 'URL must use the http or https scheme.',
            ]);

        $validator
            ->scalar('live_url')
            ->maxLength('live_url', 255)
            ->allowEmptyString('live_url')
            ->add('live_url', 'http-url', [
                'rule' => $httpUrlRule,
                'message' => 'URL must use the http or https scheme.',
            ]);

        $validator
            ->scalar('status')
            ->notEmptyString('status')
            ->inList('status', ['in_progress', 'completed', 'archived']);

        $validator
            ->date('start_date')
            ->allowEmptyDate('start_date');

        $validator
            ->integer('user_id')
            ->allowEmptyString('user_id');

        return $validator;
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
        $rules->add($rules->isUnique(['slug']), ['errorField' => 'slug']);
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }

    /**
     * Sanitize rich-text HTML in the project overview before saving.
     *
     * @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event The beforeSave event.
     * @param \Cake\Datasource\EntityInterface $entity The entity being saved.
     * @param \ArrayObject<string, mixed> $options Save options.
     * @return void
     */
    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $overview = $entity->get('overview');

        if (is_string($overview)) {
            $entity->set('overview', HtmlSanitizer::sanitizeHtml($overview));
        }
    }
}
