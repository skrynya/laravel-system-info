<?php

namespace Skrynya\Laravel\SystemInfo;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Skrynya\Laravel\SystemInfo\Contracts\ServiceProbe;
use Skrynya\Laravel\SystemInfo\Data\ServiceInfo;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;
use Skrynya\Laravel\SystemInfo\Probes\RedisProbe;
use Throwable;

final readonly class ServiceProbeRegistry
{
    public function __construct(private Repository $config, private Container $container) {}

    /** @return array<string,ServiceInfo> */
    public function collect(): array
    {
        $configured = $this->config->get('system_info.probes', []);
        if (! is_array($configured) || ! array_is_list($configured)) {
            throw new InvalidArgumentException('System info probes must be a list of ServiceProbe classes.');
        }

        $services = [];
        foreach ([RedisProbe::class, ...$configured] as $class) {
            if (! is_string($class) || ! is_subclass_of($class, ServiceProbe::class)) {
                throw new InvalidArgumentException('Every system info probe must implement ServiceProbe.');
            }
            $key = $class::key();
            if (! preg_match('/\A[a-z][a-z0-9._-]{0,63}\z/D', $key) || array_key_exists($key, $services)) {
                throw new InvalidArgumentException('System info probe keys must be unique and valid.');
            }
            try {
                $services[$key] = $this->container->make($class)->check();
            } catch (Throwable) {
                // Do not serialize arbitrary exception messages, context or credentials.
                $services[$key] = new ServiceInfo(ServiceStatus::Unavailable);
            }
        }

        return $services;
    }
}
