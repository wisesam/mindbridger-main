<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\ReadingHistory;
use App\Support\ReadingHistorySource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

require_once(config('app.root2')."/vwmldbm/config.php");
require_once(config('app.root2')."/vwmldbm/lib/code.php");
require_once(config('app.root')."/app/Libraries/code.php");
require_once(config('app.root')."/app/Libraries/book.php");
require_once(config('app.root')."/app/Helpers/bookViewHelpers.php");

class ReadingHistoryArchiveController extends Controller
{
    private function ownBookAndHistory($id): array
    {
        abort_unless(Auth::check(), 403);
        $inst = session('lib_inst');
        abort_unless($inst !== null, 403);
        $book = Book::where('inst', $inst)->where('id', $id)->firstOrFail();
        abort_unless($book->canViewBook(), 404);
        $history = ReadingHistory::where('inst', $inst)
            ->where('user_id', Auth::user()->id)
            ->where('book_id', $book->id)->first();
        return [$book, $history];
    }

    public function show($id, Request $request)
    {
        [$book, $readingHistory] = $this->ownBookAndHistory($id);
        // Leave the existing controller's normal reading workflow untouched.
        if (!$readingHistory) return app(ReadingHistoryController::class)->show($id, $request);
        $mbArchiveReason = ReadingHistorySource::reason($book, $readingHistory);
        if ($mbArchiveReason === null) return app(ReadingHistoryController::class)->show($id, $request);
        // Existing history is private user data; PDF read permission is checked
        // separately and does not prevent browsing the saved history itself.
        $theInst = new \vwmldbm\code\Inst_var(null, session('lib_inst'));
        session(['inst_uname' => $theInst->inst_uname]);
        $_SESSION['inst'] = session('lib_inst');
        $_SESSION['app.root'] = config('app.root');
        $_SESSION['app.root2'] = config('app.root2');
        $_SESSION['app.url'] = config('app.url');

        // Preserve a detected mismatch permanently, even if the creator later
        // imports another ToC. A temporary access/availability issue is not permanent.
        if (($mbArchiveReason === 'toc_changed'
                || ($mbArchiveReason === 'missing_pdf' && !ReadingHistorySource::registeredPdf($book)))
            && $readingHistory->source_retired_at === null) {
            $readingHistory->source_retired_at = now();
            $readingHistory->save();
        }
        return view('reading_history.show', compact('book', 'readingHistory', 'mbArchiveReason'));
    }

    public function destroy($id)
    {
        [$book, $history] = $this->ownBookAndHistory($id);
        abort_unless($history && ReadingHistorySource::reason($book, $history) !== null, 409);
        ReadingHistory::where('inst', $book->inst)
            ->where('user_id', Auth::user()->id)
            ->where('book_id', $book->id)
            ->where('id', $history->id)->delete();
        return redirect()->route('book.show', ['book' => $book->id])
            ->with('success', __('Your reading history was removed.'));
    }
}
