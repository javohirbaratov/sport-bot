<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin'; // F.I.Sh. va barcha shaxsiy ma'lumotlarni ko'radi
    case Admin = 'admin';            // faqat ID raqamlarni ko'radi
}
