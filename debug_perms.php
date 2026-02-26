<?php
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

echo "=== Roles & Permissions ===\n";
$roles = Role::with('permissions')->get();
foreach ($roles as $r) {
    $perms = $r->permissions->pluck('name')->toArray();
    echo "Role [{$r->name}]: " . (empty($perms) ? '(aucune permission)' : implode(', ', $perms)) . "\n";
}

echo "\n=== Permissions existantes ===\n";
$allPerms = Permission::orderBy('name')->pluck('name');
echo implode(', ', $allPerms->toArray()) . "\n";

echo "\n=== Users & roles ===\n";
$users = User::with('roles','permissions')->get();
foreach ($users as $u) {
    $roles = $u->roles->pluck('name')->toArray();
    $directPerms = $u->permissions->pluck('name')->toArray();
    echo "User [{$u->email}] roles=[" . implode(',', $roles) . "] direct_perms=[" . implode(',', $directPerms) . "]\n";
}

echo "\n=== etablissement.edit present? ===\n";
$p = Permission::where('name','etablissement.edit')->first();
echo $p ? "YES (id={$p->id})" : "NO - MISSING";
echo "\n";
