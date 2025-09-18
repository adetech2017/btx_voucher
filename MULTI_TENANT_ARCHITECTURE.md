# Multi-Tenant Architecture for Bitrix24 Marketplace

## Overview
When published to Bitrix24 Marketplace, each client (Bitrix24 portal) needs isolated data and configuration.

## Database Architecture Strategy

### Option 1: Separate Database Per Client (Recommended)

**Benefits:**
- Complete data isolation
- Easy backup/restore per client
- Better security
- Independent scaling

**Implementation:**
```php
// app/Services/TenantService.php
class TenantService
{
    public function setTenantDatabase(string $bitrix24Domain): void
    {
        $databaseName = 'btx_' . str_replace('.', '_', $bitrix24Domain);

        config(['database.connections.tenant.database' => $databaseName]);
        DB::purge('tenant');
        DB::reconnect('tenant');
    }
}

// Middleware: app/Http/Middleware/SetTenantDatabase.php
class SetTenantDatabase
{
    public function handle($request, Closure $next)
    {
        $domain = $request->header('X-Bitrix24-Domain');
        app(TenantService::class)->setTenantDatabase($domain);

        return $next($request);
    }
}
```

### Option 2: Single Database with Tenant Isolation

**Implementation:**
```php
// Add to all models
class ExpenseReimbursement extends Model
{
    protected static function booted()
    {
        static::addGlobalScope(new TenantScope);
    }
}

// app/Scopes/TenantScope.php
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $builder->where('bitrix24_domain', app('tenant.domain'));
    }
}
```

## Installation Process Flow

### 1. Marketplace Installation Handler

```php
// app/Http/Controllers/Bitrix24/AppController.php
public function install(Request $request)
{
    $domain = $request->input('DOMAIN');

    // Create tenant database
    $this->createTenantDatabase($domain);

    // Run migrations for this tenant
    $this->runTenantMigrations($domain);

    // Store installation data
    Installation::create([
        'bitrix24_domain' => $domain,
        'client_id' => $request->input('CLIENT_ID'),
        'access_token' => $request->input('AUTH_ID'),
        'status' => 'active'
    ]);

    return response()->json(['success' => true]);
}

private function createTenantDatabase(string $domain): void
{
    $databaseName = 'btx_' . str_replace('.', '_', $domain);

    DB::statement("CREATE DATABASE IF NOT EXISTS `{$databaseName}`");

    // Set tenant connection
    config(['database.connections.tenant.database' => $databaseName]);
}
```

### 2. Dynamic Configuration

```php
// config/tenant.php
return [
    'database_prefix' => 'btx_',
    'storage_path' => storage_path('app/tenants'),
    'cache_prefix' => 'tenant_',
];
```

## File Storage Strategy

### Separate Storage Per Tenant
```php
// config/filesystems.php
'tenant_receipts' => [
    'driver' => 'local',
    'root' => storage_path('app/tenants/' . app('tenant.domain') . '/receipts'),
    'url' => env('APP_URL') . '/storage/tenants/' . app('tenant.domain') . '/receipts',
    'visibility' => 'public',
],
```

## Deployment Considerations

### 1. Automated Database Provisioning
```bash
#!/bin/bash
# scripts/provision-tenant.sh

DOMAIN=$1
DB_NAME="btx_$(echo $DOMAIN | tr '.' '_')"

# Create database
mysql -u root -p"$DB_PASSWORD" -e "CREATE DATABASE $DB_NAME;"

# Run migrations
php artisan migrate --database=tenant --path=database/migrations

# Seed default data
php artisan db:seed --database=tenant --class=ExpenseTypesSeeder
```

### 2. Monitoring and Management
```php
// app/Console/Commands/TenantManagement.php
class TenantManagement extends Command
{
    public function handle()
    {
        $tenants = Installation::where('status', 'active')->get();

        foreach ($tenants as $tenant) {
            $this->info("Tenant: {$tenant->bitrix24_domain}");
            $this->checkTenantHealth($tenant);
        }
    }
}
```

## Security Considerations

### 1. Data Isolation
- Each tenant's data is completely isolated
- No cross-tenant data access possible
- Individual backup and restore capabilities

### 2. Access Control
```php
// Middleware to ensure proper tenant context
class EnsureTenantContext
{
    public function handle($request, Closure $next)
    {
        $authDomain = $this->extractDomainFromAuth($request);
        $requestDomain = $request->header('X-Bitrix24-Domain');

        if ($authDomain !== $requestDomain) {
            abort(403, 'Unauthorized tenant access');
        }

        return $next($request);
    }
}
```

## Scaling Considerations

### Database Sharding
```php
// For large scale: Route tenants to different database servers
class DatabaseShardingService
{
    public function getShardForTenant(string $domain): string
    {
        $shard = crc32($domain) % config('tenant.shard_count');
        return "shard_{$shard}";
    }
}
```

### Caching Strategy
```php
// Tenant-specific cache keys
Cache::tags(["tenant:{$domain}"])->put($key, $value);
```

## Monitoring Dashboard

Create admin interface to monitor all tenants:
- Active installations
- Database sizes
- Usage statistics
- Health checks
- Performance metrics

This architecture ensures complete isolation between Bitrix24 clients while maintaining efficient resource usage and management capabilities.