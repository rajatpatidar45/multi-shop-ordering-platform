<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->string('domain_url', 255)->nullable()->after('address');
            $table->string('domain_host', 255)->nullable()->after('domain_url');
        });

        $this->backfillDomainColumns();

        Schema::table('shops', function (Blueprint $table) {
            $table->unique('domain_url');
            $table->unique('domain_host');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('shops')) {
            return;
        }

        $columnsToDrop = [];

        if (Schema::hasColumn('shops', 'domain_host')) {
            $columnsToDrop[] = 'domain_host';
        }

        if (Schema::hasColumn('shops', 'domain_url')) {
            $columnsToDrop[] = 'domain_url';
        }

        if ($columnsToDrop === []) {
            return;
        }

        Schema::table('shops', function (Blueprint $table) use ($columnsToDrop) {
            $table->dropColumn($columnsToDrop);
        });
    }

    private function backfillDomainColumns(): void
    {
        $domainsByShopId = [];

        if (Schema::hasTable('domains')) {
            $domains = DB::table('domains')
                ->select(['shop_id', 'domain', 'is_primary', 'id'])
                ->orderByDesc('is_primary')
                ->orderBy('id')
                ->get();

            foreach ($domains as $domain) {
                $shopId = (int) $domain->shop_id;
                if ($shopId <= 0 || isset($domainsByShopId[$shopId])) {
                    continue;
                }

                $domainsByShopId[$shopId] = (string) $domain->domain;
            }
        }

        $shops = DB::table('shops')->select(['id', 'domain_url', 'domain_host'])->get();

        foreach ($shops as $shop) {
            $currentHost = strtolower(trim((string) ($shop->domain_host ?? '')));
            if ($currentHost !== '') {
                continue;
            }

            $domainUrl = trim((string) ($shop->domain_url ?? ''));
            if ($domainUrl === '' && isset($domainsByShopId[(int) $shop->id])) {
                $domainUrl = $this->normalizeDomainUrl($domainsByShopId[(int) $shop->id]);
            }

            $domainHost = $this->extractHost($domainUrl);
            if ($domainHost === null) {
                continue;
            }

            DB::table('shops')
                ->where('id', (int) $shop->id)
                ->update([
                    'domain_url' => $domainUrl,
                    'domain_host' => $domainHost,
                ]);
        }
    }

    private function normalizeDomainUrl(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return $value;
        }

        if (preg_match('/^https?:\/\//i', $value) === 1) {
            return $value;
        }

        return 'https://' . ltrim($value, '/');
    }

    private function extractHost(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $host = parse_url($value, PHP_URL_HOST);
        if (! is_string($host) || trim($host) === '') {
            $host = parse_url('//' . ltrim($value, '/'), PHP_URL_HOST);
        }

        if (! is_string($host) || trim($host) === '') {
            return null;
        }

        return strtolower(trim($host));
    }
};
