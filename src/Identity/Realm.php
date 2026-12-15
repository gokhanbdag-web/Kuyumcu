<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

enum Realm: string
{
    case Staff = 'staff';
    case Customer = 'customer';
    case Admin = 'admin';
}
