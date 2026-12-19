<?php
namespace Config;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\{CSRF,DebugToolbar,Honeypot,InvalidChars,SecureHeaders};
class Filters extends BaseFilters {
 public array $aliases=['csrf'=>CSRF::class,'toolbar'=>DebugToolbar::class,'honeypot'=>Honeypot::class,'invalidchars'=>InvalidChars::class,'secureheaders'=>SecureHeaders::class,'auth'=>\App\Filters\AuthFilter::class,'superadmin'=>\App\Filters\SuperAdminFilter::class,'tenantadmin'=>\App\Filters\TenantAdminFilter::class];
 public array $required=['before'=>[],'after'=>[]]; public array $globals=['before'=>['csrf'=>['except'=>[]]],'after'=>[]]; public array $methods=[]; public array $filters=[];
}
