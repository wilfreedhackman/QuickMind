<?php

namespace App\Console\Commands;

use App\Models\Tp;
use App\Services\Sandbox\ResultComparator;
use App\Services\Sandbox\SandboxSqlRunner;
use Illuminate\Console\Command;

/** Vérifie que chaque solution s'exécute dans le bac à sable et passe sa propre correction. */
class TpCheckCommand extends Command
{
    protected $signature = 'tp:check {slug?*}';

    protected $description = 'Vérifie les solutions des TP SQL dans le bac à sable';

    public function handle(SandboxSqlRunner $runner, ResultComparator $comparator): int
    {
        $failures = 0;
        $tps = Tp::query()->with('exercises')
            ->when($this->argument('slug'), fn ($q, $slugs) => $q->whereIn('slug', $slugs))
            ->orderBy('position')->get();

        foreach ($tps as $tp) {
            foreach ($tp->exercises as $ex) {
                $result = $runner->run($tp->sandboxSchema(), $ex->solution_sql);
                $ok = $result->error === null && $comparator->compare($result, $result, $ex->check_mode) === null;
                $failures += $ok ? 0 : 1;
                $this->components->twoColumnDetail(
                    "{$tp->code} · {$ex->position}. {$ex->title}",
                    $ok ? "<fg=green>{$result->rowCount()} lignes</>" : '<fg=red>'.($result->error->message ?? 'écart').'</>',
                );
            }
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
