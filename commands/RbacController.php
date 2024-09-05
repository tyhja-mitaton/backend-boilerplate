<?php

namespace app\commands;

use app\modules\users\models\User;
use Yii;
use yii\base\Exception;
use yii\console\Controller;

class RbacController extends Controller
{
    public static array $entities = [
        'user' => [
            'create' => [
                'description' => 'Добавление нового пользователя',
                'roles' => [
                    User::ROLE_ADMIN,
                    User::ROLE_SUPERADMIN,
                ],
            ],
            'index' => [
                'description' => 'Просмотр списка пользователей',
                'roles' => [
                    User::ROLE_ADMIN,
                    User::ROLE_SUPERADMIN,
                ],
            ],
            'view' => [
                'description' => 'Просмотр пользователя',
                'roles' => [
                    User::ROLE_ADMIN,
                    User::ROLE_SUPERADMIN,
                ],
            ],
            'update' => [
                'description' => 'Редактирование пользователя',
                'roles' => [
                    User::ROLE_ADMIN,
                    User::ROLE_SUPERADMIN,
                ],
            ],
            'delete' => [
                'description' => 'Удаление пользователя',
                'roles' => [
                    User::ROLE_ADMIN,
                    User::ROLE_SUPERADMIN,
                ],
            ],
        ],
        'import' => [
            'create' => [
                'description' => 'Добавление нового импорта',
                'roles' => [User::ROLE_ADMIN, User::ROLE_SUPERADMIN],
            ],
            'index' => [
                'description' => 'Просмотр списка импортов',
                'roles' => [User::ROLE_ADMIN, User::ROLE_SUPERADMIN],
            ],
            'view' => [
                'description' => 'Просмотр импорта',
                'roles' => [User::ROLE_ADMIN, User::ROLE_SUPERADMIN],
            ],
            'update' => [
                'description' => 'Редактирование импорта',
                'roles' => [User::ROLE_ADMIN, User::ROLE_SUPERADMIN],
            ],
            'delete' => [
                'description' => 'Удаление импорта',
                'roles' => [User::ROLE_ADMIN, User::ROLE_SUPERADMIN],
            ],
        ],
    ];

    /**
     * @throws Exception
     * @throws \Exception
     */
    public function actionInit(): void
    {
        $auth = Yii::$app->authManager;
        $entities = self::$entities;
        $auth->removeAllRoles();
        foreach (User::ROLE_MAP as $role => $roleName) {
            // добавляем роль
            $$role = $auth->createRole($role);
            $$role->description = 'Роль ' . $roleName;
            $auth->add($$role);
        }
        $auth->removeAllPermissions();
        foreach ($entities as $entity => $permissions) {
            foreach ($permissions as $permission => $permissionData) {
                $authPermission = $auth->createPermission($entity . '_' . $permission);
                $authPermission->description = $permissionData['description'];
                $auth->add($authPermission);
                foreach ($permissionData['roles'] as $role) {
                    $auth->addChild($$role, $authPermission);
                }
            }
        }
        $users = User::find()->all();
        $auth->removeAllAssignments();
        foreach ($users as $user) {
            /** @var $user User */
            if (!$auth->checkAccess($user->id, $user->role)) {
                $auth->assign(${$user->role}, $user->id);
            }
        }
    }
}