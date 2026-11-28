<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Client\Model{
/**
 * @property string $id
 * @property string $company_id
 * @property string $name
 * @property string|null $contact_person
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $note
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $created_by
 * @property string $updated_by
 * @property-read \App\Company\Model\Company $company
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client newModelQuery()
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client newQuery()
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client orderByName(\App\Common\Enum\SortDirection $direction)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client query()
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereActive(bool $isActive)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereCompany(string $companyId)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereCompanyId($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereContactPerson($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereCreatedAt($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereCreatedBy($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereEmail($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereId($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereIsActive($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereName($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereNameContains(string $search)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereNote($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client wherePhone($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereUpdatedAt($value)
 * @method static \App\Client\Model\ClientEloquentBuilder<static>|Client whereUpdatedBy($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperClient {}
}

namespace App\Company\Model{
/**
 * @property string $id
 * @property string $name
 * @property \Carbon\CarbonImmutable $registered_at
 * @property bool $is_readonly
 * @property bool $is_deactivated
 * @property int|null $max_users
 * @property int|null $max_projects
 * @property int|null $max_tasks_per_project
 * @property int|null $max_storage_mb
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $created_by
 * @property string $updated_by
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereIsDeactivated($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereIsReadonly($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereMaxProjects($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereMaxStorageMb($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereMaxTasksPerProject($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereMaxUsers($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereRegisteredAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Company whereUpdatedBy($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperCompany {}
}

namespace App\User\Model{
/**
 * @property string $id
 * @property string|null $company_id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $locale
 * @property bool $is_active
 * @property bool $is_superadmin
 * @property bool $is_system
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $created_by
 * @property string $updated_by
 * @property-read \App\Company\Model\Company|null $company
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Role> $roles
 * @property-read int|null $roles_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Permission> $teams
 * @property-read int|null $teams_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Sanctum\PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @method static \App\User\Model\UserEloquentBuilder<static>|User newModelQuery()
 * @method static \App\User\Model\UserEloquentBuilder<static>|User newQuery()
 * @method static \App\User\Model\UserEloquentBuilder<static>|User orderByEmail(\App\Common\Enum\SortDirection $direction)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User orderByName(\App\Common\Enum\SortDirection $direction)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User permission($permissions, bool $without = false)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User query()
 * @method static \App\User\Model\UserEloquentBuilder<static>|User role($roles, ?string $guard = null, bool $without = false)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User team($teams, bool $without = false)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereActive(bool $isActive)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereCompany(string $companyId)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereCompanyId($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereCreatedAt($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereCreatedBy($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereEmail($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereHasCompany()
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereId($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereIsActive($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereIsSuperadmin($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereIsSystem($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereLocale($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereName($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereNameOrEmailContains(string $search)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereNotSystem()
 * @method static \App\User\Model\UserEloquentBuilder<static>|User wherePassword($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereUpdatedAt($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User whereUpdatedBy($value)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User withoutPermission($permissions)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User withoutRole($roles, ?string $guard = null)
 * @method static \App\User\Model\UserEloquentBuilder<static>|User withoutTeam($teams)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperUser {}
}

