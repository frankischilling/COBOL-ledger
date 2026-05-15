<?php

final class WholesaleLedgerApp
{
    private string $root;

    public function __construct(string $root)
    {
        $this->root = $root;
    }

    public function ensureRuntime(): void
    {
        foreach (['runtime/input', 'runtime/reports', 'runtime/work', 'bin'] as $dir) {
            $path = $this->root . '/' . $dir;
            if (!is_dir($path)) {
                mkdir($path, 0775, true);
            }
        }

        $currentInventory = $this->root . '/runtime/work/inventory-current.csv';
        if (!is_file($currentInventory)) {
            copy($this->root . '/data/seed/inventory.csv', $currentInventory);
        }
    }

    public function handlePost(array $post): array
    {
        $action = $post['action'] ?? '';

        try {
            if ($action === 'generate') {
                $format = $this->normalizeFormat($post['format'] ?? 'CSV');
                $file = $this->generateSampleOrders($format);
                return ['type' => 'ok', 'message' => "Generated {$file}"];
            }

            if ($action === 'paste') {
                $format = $this->normalizeFormat($post['format'] ?? 'CSV');
                $file = $this->savePastedOrders($format, $post['orders'] ?? '');
                return ['type' => 'ok', 'message' => "Saved {$file}"];
            }

            if ($action === 'run') {
                $format = $this->normalizeFormat($post['format'] ?? 'CSV');
                $input = $this->safeRuntimeFile('runtime/input', $post['input_file'] ?? '');
                $run = $this->runBatch($input, $format);
                return [
                    'type' => $run['code'] === 0 ? 'ok' : 'error',
                    'message' => $run['code'] === 0 ? "Batch {$run['run_id']} complete" : "Batch failed",
                    'run' => $run,
                ];
            }

            if ($action === 'reset') {
                $this->resetRuntime();
                return ['type' => 'ok', 'message' => 'Runtime reset'];
            }
        } catch (Throwable $error) {
            return ['type' => 'error', 'message' => $error->getMessage()];
        }

        return ['type' => 'error', 'message' => 'Unknown action'];
    }

    public function listInputs(): array
    {
        return $this->listFiles('runtime/input', ['csv', 'txt', 'dat']);
    }

    public function listReports(): array
    {
        return $this->listFiles('runtime/reports', ['txt', 'csv']);
    }

    public function readReport(?string $name): ?array
    {
        if ($name === null || $name === '') {
            return null;
        }

        $path = $this->safeRuntimeFile('runtime/reports', $name);
        return [
            'name' => basename($path),
            'content' => file_get_contents($path),
        ];
    }

    private function generateSampleOrders(string $format): string
    {
        $orders = [
            ['ORD0000001', 'CUST0001', 'SKU1001', 50, '2026-05-15'],
            ['ORD0000002', 'CUST0002', 'SKU1002', 250, '2026-05-15'],
            ['ORD0000003', 'CUST0003', 'SKU1003', 5, '2026-05-15'],
            ['ORD0000004', 'CUST0004', 'SKU1004', 40, '2026-05-15'],
            ['ORD0000005', 'CUST0001', 'SKU9999', 3, '2026-05-15'],
            ['ORD0000006', 'CUST0004', 'SKU1003', 10, '2026-05-15'],
        ];

        $timestamp = date('Ymd-His');
        $extension = $format === 'CSV' ? 'csv' : 'txt';
        $name = "orders-{$timestamp}-" . strtolower($format) . ".{$extension}";
        $path = $this->root . '/runtime/input/' . $name;

        $lines = [];
        foreach ($orders as $order) {
            if ($format === 'CSV') {
                $lines[] = implode(',', $order);
            } else {
                $lines[] = sprintf(
                    '%-10s%-8s%-8s%05d%-10s',
                    $order[0],
                    $order[1],
                    $order[2],
                    $order[3],
                    $order[4]
                );
            }
        }

        file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL);
        return $name;
    }

    private function savePastedOrders(string $format, string $orders): string
    {
        $content = trim(str_replace(["\r\n", "\r"], "\n", $orders));
        if ($content === '') {
            throw new RuntimeException('Order input is empty');
        }

        $timestamp = date('Ymd-His');
        $extension = $format === 'CSV' ? 'csv' : 'txt';
        $name = "orders-pasted-{$timestamp}-" . strtolower($format) . ".{$extension}";
        file_put_contents($this->root . '/runtime/input/' . $name, $content . PHP_EOL);
        return $name;
    }

    private function runBatch(string $inputPath, string $format): array
    {
        $this->compileIfNeeded();

        $runId = 'run-' . date('Ymd-His') . '-' . strtolower($format);
        $relativeInput = 'runtime/input/' . basename($inputPath);
        $control = implode(PHP_EOL, [$relativeInput, $format, $runId]) . PHP_EOL;
        file_put_contents($this->root . '/runtime/work/batch-control.txt', $control);

        $result = $this->runCommand('./bin/wholesale-batch');
        $result['run_id'] = $runId;
        return $result;
    }

    private function compileIfNeeded(): void
    {
        $binary = $this->root . '/bin/wholesale-batch';
        $source = $this->root . '/src/cobol/wholesale_batch.cob';
        $copybook = $this->root . '/src/copybooks/batch-tables.cpy';

        if (is_file($binary) && filemtime($binary) >= max(filemtime($source), filemtime($copybook))) {
            return;
        }

        $result = $this->runCommand('./scripts/build.sh');
        if ($result['code'] !== 0) {
            throw new RuntimeException(trim($result['stderr'] ?: $result['stdout'] ?: 'Build failed'));
        }
    }

    private function resetRuntime(): void
    {
        foreach (['runtime/input', 'runtime/reports'] as $dir) {
            foreach (glob($this->root . '/' . $dir . '/*') ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }

        @unlink($this->root . '/runtime/work/batch-control.txt');
        copy($this->root . '/data/seed/inventory.csv', $this->root . '/runtime/work/inventory-current.csv');
    }

    private function normalizeFormat(string $format): string
    {
        $format = strtoupper(trim($format));
        if ($format === 'FIXED-WIDTH') {
            $format = 'FIXED';
        }

        if (!in_array($format, ['CSV', 'FIXED'], true)) {
            throw new RuntimeException('Unsupported order format');
        }

        return $format;
    }

    private function listFiles(string $dir, array $extensions): array
    {
        $base = $this->root . '/' . $dir;
        $files = [];

        foreach (glob($base . '/*') ?: [] as $path) {
            if (!is_file($path)) {
                continue;
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($extension, $extensions, true)) {
                continue;
            }

            $files[] = [
                'name' => basename($path),
                'size' => filesize($path),
                'mtime' => filemtime($path),
            ];
        }

        usort($files, static fn (array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
        return $files;
    }

    private function safeRuntimeFile(string $dir, string $name): string
    {
        $name = basename($name);
        if ($name === '') {
            throw new RuntimeException('No file selected');
        }

        $path = $this->root . '/' . $dir . '/' . $name;
        $realBase = realpath($this->root . '/' . $dir);
        $realPath = realpath($path);

        if ($realBase === false || $realPath === false || strncmp($realPath, $realBase, strlen($realBase)) !== 0) {
            throw new RuntimeException('File is outside the runtime folder');
        }

        return $realPath;
    }

    private function runCommand(string $command): array
    {
        $descriptorSpec = [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptorSpec, $pipes, $this->root);
        if (!is_resource($process)) {
            throw new RuntimeException("Unable to run {$command}");
        }

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);

        return [
            'code' => $code,
            'stdout' => $stdout,
            'stderr' => $stderr,
        ];
    }
}
