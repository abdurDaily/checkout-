<?php

namespace App\Http\Controllers\Backend\Product;

use App\Models\Image\Image;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SweetAlert2\Laravel\Swal;
use App\Models\Product\Product;
use App\Models\Category\Categoty;
use App\Http\Controllers\Controller;

class ProductController extends Controller
{
    //* INDEX 
    public function productIndex()
    {
        $categories = Categoty::get();
        return view('backend.product.index', compact('categories'));
    }

    //* STORE 
    public function productCreate(Request $request)
    {
        $product = new Product();
        $product->title = $request->title;
        $product->categoty_id = $request->category_id;
        $product->slug = 'product' . time() . Str::slug($request->title); // i-phone-15
        $product->price = $request->price;
        $product->dis_price = $request->dis_price;
        $product->is_stock = $request->stock;
        $product->status = $request->status;
        $product->descriptions = $request->descriptions;
        $product->save();
        Swal::success([
            'title' => 'New Product Added! ',
        ]);
        return back();
    }

    //* SHOW 
    public function productShow()
    {
        $products = Product::simplePaginate(10);
        return view('backend.product.show', compact('products'));
    }

    //* EDIT 
    public function productEdit($id)
    {
        $categories = Categoty::get();
        $editProduct = Product::find($id);
        // dd($editProduct);
        return view('backend.product.edit', compact('editProduct', 'categories'));
    }
    //* UPDATE 
    public function productUpdate(Request $request, $id)
    {
        $product = Product::find($id);
        $product->title = $request->title;
        $product->categoty_id = $request->category_id;
        $product->slug = 'product' . time() . Str::slug($request->title); // i-phone-15
        $product->price = $request->price;
        $product->dis_price = $request->dis_price;
        $product->is_stock = $request->stock;
        $product->status = $request->status;
        $product->descriptions = $request->descriptions;
        $product->save();
        Swal::success([
            'title' => 'Product Updated!',
        ]);
        return redirect()->route('dashboard.product.show');
    }

    //* delete 
    public function productDelete($id)
    {
        $product = Product::find($id)->delete();
        return redirect()->route('dashboard.product.show');
    }
    //* productImage
    public function productImage()
    {
        $products = Product::select('id', 'title')->get();
        // dd($products);
        return view('backend.product.image', compact('products'));
    }


    //**productImagesStore 

    public function productImagesStore(Request $request)
    {



        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $uniName = 'product-' . time() . '.' . $image->getClientOriginalName();
                $image->storeAs('product/', $uniName, 'public');
                Image::create([
                    'image' => $uniName,
                    'product_id' => $request->product_id,
                ]);
            }
        }
    }


    //* productImageShow
    public function productImageShow()
    {
        $images = Product::with('images')->simplePaginate(10);
        // dd($images);
        return view('backend.product.imageShow', compact('images'));
    }

    //* EDIT 
    public function productImageEdit($id)
    {
        $products = Product::select('id', 'title')->get();
        $findImages = Product::with('images')->find($id);

        // dd($products,$findImages);
        return view('backend.product.editImage', compact('products', 'findImages'));
    }


    //* DELETE 
    public function productImageDelete($id)
    {
        Image::find($id)->delete();
        return back();
    }

    //* UPDATE 
    public function productImageUpdate(Request $request, $id)
    {


        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $uniName = 'product-' . time() . '.' . $image->getClientOriginalName();
                $image->storeAs('product/', $uniName, 'public');
                Image::create([
                    'image' => $uniName,
                    'product_id' => $request->product_id,
                ]);
            }
        }
        return redirect()->route('dashboard.product.image.show');
    }


    //* addToCart
    public function addToCart($id)
    {
        $product = Product::with('images')->find($id);
        $cart = session('cart', []);

        if (isset($cart[$id])) {
            $cart[$id]['qty'] += 1;
            session()->put('cart', $cart);
        } else {

            $cart[$id] = [
                'title' => $product->title,
                'descriptions' => $product->descriptions,
                'price' => $product->price,
                'qty' => 1,
                'image' => $product->images[0]->image ?? '',
            ];
        }


        session()->put('cart', $cart);
        return redirect()->back()->with('success', 'new cart added!');
    }

    public function cartDelete($id)
    {
        $cart = session('cart', []);
        if (isset($cart[$id])) {
            unset($cart[$id]);
            session()->put('cart', $cart);
        }
        return redirect()->back()->with('success', 'cart deleted!');
    }


    public function checkoutForm()
    {
        return view('frontend.checkoutForm');
    }


    public function order(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email',
            'phone' => 'required|string',
            'address' => 'required|string',
            'payment_method' => 'required|in:cash_on_delivery,online_payment',
        ]);

        $cart = session('cart', []);

        if (empty($cart)) {
            return redirect()->back()->with('error', 'Your cart is empty.');
        }

        $totalAmount = 0;
        foreach ($cart as $cartItem) {
            $totalAmount += ((float)($cartItem['price'] ?? 0)) * ((int)($cartItem['qty'] ?? 0));
        }

        if ($request->payment_method === 'online_payment') {
            # Here you have to receive all the order data to initate the payment.
            # Let's say, your oder transaction informations are saving in a table called "orders"
            # In "orders" table, order unique identity is "transaction_id". "status" field contain status of the transaction, "amount" is the order amount to be paid and "currency" is for storing Site Currency which will be checked with paid currency.

            $post_data = array();
            $post_data['total_amount'] = (string) max(10, $totalAmount); # You cant not pay less than 10
            $post_data['currency'] = "BDT";
            $post_data['tran_id'] = uniqid(); // tran_id must be unique

            # CUSTOMER INFORMATION
            $post_data['cus_name'] = $request->name;
            $post_data['cus_email'] = $request->email;
            $post_data['cus_add1'] = $request->address;
            $post_data['cus_add2'] = "";
            $post_data['cus_city'] = "";
            $post_data['cus_state'] = "";
            $post_data['cus_postcode'] = "";
            $post_data['cus_country'] = "Bangladesh";
            $post_data['cus_phone'] = $request->phone;
            $post_data['cus_fax'] = "";

            # SHIPMENT INFORMATION
            $post_data['ship_name'] = "Store Test";
            $post_data['ship_add1'] = "Dhaka";
            $post_data['ship_add2'] = "Dhaka";
            $post_data['ship_city'] = "Dhaka";
            $post_data['ship_state'] = "Dhaka";
            $post_data['ship_postcode'] = "1000";
            $post_data['ship_phone'] = "";
            $post_data['ship_country'] = "Bangladesh";

            $post_data['shipping_method'] = "NO";
            $post_data['product_name'] = "Cart Items";
            $post_data['product_category'] = "Goods";
            $post_data['product_profile'] = "physical-goods";

            # OPTIONAL PARAMETERS
            $post_data['value_a'] = "ref001";
            $post_data['value_b'] = "ref002";
            $post_data['value_c'] = "ref003";
            $post_data['value_d'] = "ref004";

            #Before  going to initiate the payment order status need to insert or update as Pending.
            $update_product = DB::table('orders')
                ->where('transaction_id', $post_data['tran_id'])
                ->updateOrInsert([
                    'name' => $post_data['cus_name'],
                    'email' => $post_data['cus_email'],
                    'phone' => $post_data['cus_phone'],
                    'amount' => $post_data['total_amount'],
                    'status' => 0, // Pending
                    'address' => $post_data['cus_add1'],
                    'transaction_id' => $post_data['tran_id'],
                    'currency' => $post_data['currency']
                ]);

            $sslc = new \App\Library\SslCommerz\SslCommerzNotification();
            # initiate(Transaction Data , false: Redirect to SSLCOMMERZ gateway/ true: Show all the Payement gateway here )
            $payment_options = $sslc->makePayment($post_data, 'hosted');

            if (!is_array($payment_options)) {
                print_r($payment_options);
                $payment_options = array();
            }

            return; // makePayment will redirect; keep method signature satisfied
        }

        // Cash on Delivery flow: create order and show confirmation
        // Persist order as Complete (COD pending in real life)
        $tranId = uniqid('cod_');
        DB::table('orders')
            ->where('transaction_id', $tranId)
            ->updateOrInsert([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'amount' => $totalAmount,
                'status' => 1,
                'address' => $request->address,
                'transaction_id' => $tranId,
                'currency' => 'BDT',
            ]);

        // Optionally clear cart for COD
        session()->forget('cart');

        return redirect()->route('checkout.form')->with('success', 'Order placed with Cash on Delivery.');
    }
}
