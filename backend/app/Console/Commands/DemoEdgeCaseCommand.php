<?php

namespace App\Console\Commands;

use App\Exceptions\CheckoutException;
use App\Services\DemoService;
use Illuminate\Console\Command;

class DemoEdgeCaseCommand extends Command
{
    protected $signature = 'demo:edge-case';

    protected $description = 'Jalankan skenario demo 30%: checkout 5 barang dengan pembelian online di tengah proses';

    public function handle(DemoService $demoService): int
    {
        $this->info('=== DEMO EDGE CASE: THE 30% HARD PROBLEM ===');
        $this->newLine();

        try {
            $result = $demoService->runEdgeCaseDemo();
        } catch (CheckoutException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($result['timeline'] as $step) {
            $this->line(sprintf(
                '  %d. [%s] %s',
                $step['step'],
                $step['phase'],
                $step['message']
            ));
        }

        $this->newLine();

        $this->table(
            ['#', 'Barang', 'Stok Awal', 'Stok Akhir', 'Status'],
            array_map(fn (array $item) => [
                $item['position'],
                $item['name'],
                $item['initial_stock'],
                $item['final_stock'],
                $item['restored'] ? 'Utuh (rollback)' : 'Terjual online',
            ], $result['items'])
        );

        $this->newLine();

        if ($result['failure']) {
            $this->warn(sprintf(
                'Pesan error checkout: %s (HTTP %d)',
                $result['failure']['message'],
                $result['failure']['http_status']
            ));
        }

        if ($result['rollback']['success']) {
            $this->info('✓ '.$result['rollback']['message']);
            $this->line(sprintf('Durasi demo: %.2f ms', $result['duration_ms']));

            return self::SUCCESS;
        }

        $this->error('✗ '.$result['rollback']['message']);

        return self::FAILURE;
    }
}
