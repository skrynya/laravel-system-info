<?php

namespace Skrynya\Laravel\SystemInfo\Probes;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\DB;
use PDO;
use Skrynya\Laravel\SystemInfo\Data\DatabaseInfo;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;
use Throwable;

final readonly class DatabaseProbe
{
    public function __construct(private Repository $config) {}

    public function check(): DatabaseInfo
    {
        $configured = $this->config->get('system_info.database.connection');
        $name = is_string($configured) && $configured !== '' ? $configured : $this->config->get('database.default');
        $connections = $this->config->get('database.connections', []);
        $driver = is_string($name) && is_array($connections) ? ($connections[$name]['driver'] ?? null) : null;
        $driver = is_string($driver) ? $driver : null;

        if (! $this->config->get('system_info.database.enabled', true)) {
            return new DatabaseInfo(ServiceStatus::Disabled, $driver);
        }

        try {
            $connection = DB::connection(is_string($name) ? $name : null);
            $driver = $connection->getDriverName();
            // One read-only query confirms the selected connection is responsive.
            $connection->selectOne('select 1 as alive');
        } catch (Throwable) {
            return new DatabaseInfo(ServiceStatus::Unavailable, $driver);
        }

        $version = null;
        try {
            $attribute = $connection->getReadPdo()->getAttribute(PDO::ATTR_SERVER_VERSION);
            $version = is_string($attribute) && $attribute !== '' ? $attribute : null;
        } catch (Throwable) {
            // A responsive driver may not expose server metadata.
        }

        $bytes = null;
        if ($driver === 'pgsql') {
            try {
                $size = $connection->selectOne('select pg_database_size(current_database()) as bytes');
                $value = filter_var($size->bytes ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                $bytes = $value === false ? null : $value;
            } catch (Throwable) {
                // Restricted accounts may not have permission to inspect database size.
            }
        }

        return new DatabaseInfo(ServiceStatus::Connected, $driver, $version, $bytes);
    }
}
