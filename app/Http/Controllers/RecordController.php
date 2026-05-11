<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\AiService;
use Illuminate\Http\Request;

class RecordController extends Controller
{
    public function home()
    {
        return view('app');
    }

    public function index()
    {
        return Record::orderBy('updated_at', 'desc')->get();
    }

    public function store(Request $request, AiService $aiService)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $ai = $aiService->review($validated['title'], $validated['content']);

        if ($ai['status'] === 'rejected') {
            return response()->json([
                'message' => 'AI rejected the submission.',
                'feedback' => $ai['feedback'],
            ], 422);
        }

        $record = Record::create([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'optimized_content' => $ai['optimized'],
            'ai_feedback' => $ai['feedback'],
            'status' => $ai['status'],
        ]);

        return response()->json(['record' => $record, 'ai' => $ai], 201);
    }

    public function update(Request $request, Record $record, AiService $aiService)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $ai = $aiService->review($validated['title'], $validated['content']);

        if ($ai['status'] === 'rejected') {
            return response()->json([
                'message' => 'AI rejected the submission.',
                'feedback' => $ai['feedback'],
            ], 422);
        }

        $record->update([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'optimized_content' => $ai['optimized'],
            'ai_feedback' => $ai['feedback'],
            'status' => $ai['status'],
        ]);

        return response()->json(['record' => $record, 'ai' => $ai]);
    }

    public function destroy(Record $record)
    {
        $record->delete();

        return response()->json(['deleted' => true]);
    }
}
