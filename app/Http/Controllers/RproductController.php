<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddProductRequest;
use App\Models\Produit;
use Illuminate\Http\Request;
use Cloudinary\Cloudinary;
use App\Mail\TestMail;
use Illuminate\Support\Facades\Mail;

class RproductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $produits=Produit::paginate(3);
        return view('home', ['products' => $produits ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('addproduit');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AddProductRequest $request)
    {


        $request->validated();
/*
         // récupérer les valeurs des champs :
         $nom=$request->input('nom');
         $prix=$request->input('prix');
         $categorie=$request->input('categorie');
         $image=$request->file('image')->getClientOriginalName();

         //Créer un objet Produit

         $Produit= new Produit();

         $Produit->nom=$nom;
         $Produit->prix=$prix;
         $Produit->categorie=$categorie;
         $Produit->image=$image;

           // enregistrer dans la table articles
         $Produit->save();

           // enregistrer dans le dossier (public\images)


           $request->file('image')->move(public_path('imgs'), $image);

           return back()->with('success','You have successfully added a new Product.');
           */


$cloudinary = new Cloudinary([
    'cloud' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key'    => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
    ],
]);

$result = $cloudinary->uploadApi()->upload(
    $request->file('image')->getRealPath(),
    [
        'folder' => 'produits',
    ]
);

$imageUrl = $result['secure_url'];

        // 3) Save en DB
        $produit = new Produit();
        $nom=$request->input('nom');
         $prix=$request->input('prix');
         $categorie=$request->input('categorie');


          $produit->nom=$nom;
         $produit->prix=$prix;
         $produit->categorie=$categorie;

        // adapte le nom de colonne selon ta DB :
        // ex: image, image_url, photo, etc.
        $produit->image = $imageUrl;

        $produit->save();

        // 4) Redirect
      return back()->with('success','You have successfully added a new Product.');






    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
     public function edit(string $id)
    {
        $produit=Produit::find($id);
       return view('edit')->with('produit', $produit);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AddProductRequest $request, $id)
    {
        $request->validated();

        // récupérer les nouvelles valeurs des champs :
        $nom=$request->input('nom');
        $prix=$request->input('prix');
        $categorie=$request->input('categorie');

        $image='';



       // récupérer l'objet Produit via l'id

        $Produit=Produit::find($id);

       // update with save



         $Produit->nom=$nom;
         $Produit->prix=$prix;
         $Produit->categorie=$categorie;
         if($request->hasFile('image')) {
            $image=$request->file('image')->getClientOriginalName();
// upload cloudinary




$cloudinary = new Cloudinary([
    'cloud' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key'    => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
    ],
]);

$result = $cloudinary->uploadApi()->upload(
    $request->file('image')->getRealPath(),
    [
        'folder' => 'produits',
    ]
);

$image = $result['secure_url'];   }else{
            $image= $Produit->image;
        }
         $Produit->image=$image;


         $Produit->save();



          return back()->with('successupdate','You have successfully updated a product.');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {


         // récupérer l'objet article via l'id

         $Produit=Produit::find($id);


         // delete with delete

         $Produit->delete();

         return back()->with('successdelete','You have successfully deleted a product.');

    }



    public function sendEmail(Request $request)
{
    $data = [
        'recipient_email' => $request->input('recipient_email'),
        'subject' => $request->input('subject'),
        'message' => $request->input('message'),
    ];

    // Envoyer l'e-mail en utilisant la classe Mailable
    Mail::to($data['recipient_email'])->send(new TestMail($data));

    return back()->with('success','Email sent successfully!');
}


public function email()
    {
        return view('email');
    }
	
	
	
	
	
	public function cart()
    {


         return view('cart');

    }

    public function addToCart($id)
    {


        $product = Produit::find($id);


        $cart = session()->get('cart');

        // if cart is empty then this the first product
        if(!$cart) {

            $cart = [
                    $id => [
                        "name" => $product->nom,
                        "quantity" => 1,
                        "price" => $product->prix,
                        "photo" => $product->image
                    ]
            ];

            session()->put('cart', $cart);

            return redirect()->back()->with('success', 'added to cart successfully!');
        }

        // if cart not empty then check if this product exist then increment quantity
        if(isset($cart[$id])) {

            $cart[$id]['quantity']++;

            session()->put('cart', $cart); // this code put product of choose in cart

            return redirect()->back()->with('success', 'Product added to cart successfully!');

        }

        // if item not exist in cart then add to cart with quantity = 1
        $cart[$id] = [
            "name" => $product->nom,
            "quantity" => 1,
            "price" => $product->prix,
            "photo" => $product->image
        ];

        session()->put('cart', $cart); // this code put product of choose in cart

        return redirect()->back()->with('success', 'Product added to cart successfully!');



    }


     // update product of choose in cart
 public function updatec(Request $request)
 {
     if($request->input('id') and $request->quantity)
     {
         $cart = session()->get('cart');

         $cart[$request->id]["quantity"] = $request->quantity;

         session()->put('cart', $cart);

         session()->flash('success', 'Cart updated successfully');
     }

 }

 // delete or remove product of choose in cart
 public function removec(Request $request)
 {
     if($request->id) {

         $cart = session()->get('cart');

         if(isset($cart[$request->id])) {

             unset($cart[$request->id]);

             session()->put('cart', $cart);
         }

         session()->flash('success', 'Product removed successfully');
     }
}

}
