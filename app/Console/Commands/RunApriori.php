<?php

namespace App\Console\Commands;

use App\Services\AprioriService;
use Illuminate\Console\Command;

class RunApriori extends Command
{
    protected $signature   = 'apriori:run {--support=0.2} {--confidence=0.5}';
    protected $description = 'Jalankan algoritma Apriori dan simpan hasilnya ke DB';

    public function handle(): void
    {
        $this->info('Memulai komputasi Apriori...');

        $service = new AprioriService(
            minSupport:    (float) $this->option('support'),
            minConfidence: (float) $this->option('confidence'),
        );

        $count = $service->run();

        $this->info("Selesai. {$count} association rules tersimpan.");
    }
}