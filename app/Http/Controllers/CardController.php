<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Image;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class CardController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index() {
    $cards = Card::orderBy("created_at", "desc")->get();

    return view("home", [
      "cards" => $cards
    ]);
  }

  /**
   * Show the form for creating a new resource.
   */
  public function create(){
    //
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request) {
    try {
      $validator = Validator::make($request->all(), [
        "title" => "required|string",
        "files"   => "required|array|min:1",
        "files.*" => "required|file|mimes:jpg,jpeg,png|max:10024" // max 10MB per file
      ]);

      if($validator->fails()) throw new \Exception("Save failed!");

      $card = Card::create([
        "title" => $request->title,
        "description" => $request->description
      ]);

      foreach ($request->file("files") as $file) {
        $path = $file->store("", "s3");
        $url = Storage::cloud()->url($path);
        
        Image::create([
          "url" => $url,
          "card_id" => $card->id
        ]);
      }

      return redirect()->to("/")->with("success", "Save successfully!");

    } catch (\Throwable $e) {
      return redirect()->back()->with("error", $e->getMessage());
    }
  }

  /**
   * Display the specified resource.
   */
  public function show(Card $card){
    //
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(Card $card){
    $cards = Card::orderBy("created_at", "desc")->get();

    return view("home", [
      "cards" => $cards,
      "card" => $card,
      "show_modal" => true
    ]);
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Card $card){
    try {
      $validator = Validator::make($request->all(), [
        "title" => "required|string"
      ]);

      if($validator->fails()) throw new \Exception("Update failed!");

      $card->update([
        "title" => $request->title,
        "description" => $request->description
      ]);

      $images_id = $request->images_id ?? [];
      Image::where("card_id", $card->id)->whereNotIn("id", $images_id)->delete();

      if ($request->hasFile("files")) {
        foreach ($request->file("files") as $file) {
          $path = $file->store("", "s3");
          $url = Storage::cloud()->url($path);
          
          Image::create([
            "url" => $url,
            "card_id" => $card->id
          ]);
        }
      }

      return redirect()->to("/")->with("success", "Update successfully!");

    } catch (\Throwable $e) {
      return redirect()->to("/")->with("error", $e->getMessage());
    }
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(Card $card){
    $card->delete();
    return redirect()->to("/")->with("success", "Delete successfully!");
  }
}
