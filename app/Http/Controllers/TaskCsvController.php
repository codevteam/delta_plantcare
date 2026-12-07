<?php

namespace App\Http\Controllers;

use App\Services\TaskSyncService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskCsvController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        $tasks = $request->user()->careTasks()->with('plant')->orderBy('due_date')->get();

        return response()->streamDownload(function () use ($tasks) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['id', 'plant', 'task_type', 'due_date', 'status', 'completed_at', 'notes', 'sync_version', 'updated_at']);
            foreach ($tasks as $task) {
                fputcsv($handle, [$task->id, $task->plant->name, $task->task_type, $task->due_date?->toDateString(), $task->status, $task->completed_at?->toISOString(), $task->notes, $task->sync_version, $task->updated_at?->toISOString()]);
            }
            fclose($handle);
        }, 'plantcare-tasks.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, TaskSyncService $sync)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $headers = fgetcsv($handle);
        if (! is_array($headers) || count($headers) < 2) {
            fclose($handle);
            return back()->withErrors(['file' => 'ساختار CSV معتبر نیست.']);
        }
        $headers = array_map(static fn ($header) => trim((string) $header), $headers);
        $results = ['accepted' => 0, 'rejected' => 0];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($headers)) {
                $results['rejected']++;
                continue;
            }
            $change = array_combine($headers, $row);
            if (! is_array($change) || empty($change['id']) || empty($change['updated_at'])) {
                $results['rejected']++;
                continue;
            }
            $result = $sync->apply($request->user(), $change);
            $results[$result['accepted'] ? 'accepted' : 'rejected']++;
        }
        fclose($handle);

        return back()->with('success', "درون‌ریزی انجام شد؛ {$results['accepted']} تغییر پذیرفته و {$results['rejected']} مورد رد شد.");
    }
}
