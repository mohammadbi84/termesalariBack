<?php

namespace App\Http\Controllers;

use App\Agency;
use App\Amazing;
use App\Article;
use App\Bedcover;
use Illuminate\Http\Request;
use App\Tablecloth;
use App\Shoe;
use App\Orderitem;
use App\Price;
use App\Slideshow;
use App\Category;
use App\CertificateSection;
use App\Client;
use App\Color;
use App\ColorDesign;
use App\Comment;
use App\Design;
use App\Fabric;
use App\Generation;
use App\Mainvideo;
use App\MissionSection;
use App\Pillow;
use App\Popup;
use App\Prayermat;
use App\ProductAuthenticitySection;
use App\TrustSection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class HomestoreController extends Controller
{
    public function index()
    {
        $agencies = Agency::with('city', 'state')->orderBy('city_id', 'asc')->get();
        $popups = Popup::active()
            ->with(['images' => function ($query) {
                $query->orderBy('order');
            }])
            ->orderBy('sort', 'asc')->get();
        $topRequests = Orderitem::with('orderitemable')
            ->select(DB::raw('sum(count) as sum, orderitemable_id, orderitemable_type'))
            ->groupBy('orderitemable_id', 'orderitemable_type')
            ->orderby('sum', 'desc')
            ->take(20)
            ->get();

        $topRequests = $topRequests->filter(function ($item) {
            // dd($item);
            if ($item->orderitemable == null) {
                return false;
            } else if ($item->orderitemable->visibility == 0) {
                return false;
            } else
                return true;
        });


        $amazings = Amazing::query()->where('active', 1)
            ->where('is_passed', 0)
            ->where('is_applied', 1)
            ->where('start_date', '<=', now())->where('end_date', '>=', now())
            ->with('productable')->take(10)->get();

        // return $amazings;

        $newestProducts = $this->getNewestProducts(20);

        $allSermeh = Category::where('title', 'like', '%سرمه%')
            ->get();
        $sermehProducts = [];
        foreach ($allSermeh as $sermeh) {
            $products = $sermeh->model::where('category_id', $sermeh->id)
                ->get();
            foreach ($products as $product) {
                if ($product->visibility == 1) {
                    array_push($sermehProducts, $product);
                }
            }
        }
        // dd($sermehProducts);

        $allCategories = Category::where('parent_id', 0)
            ->get();
        foreach ($allCategories as $key => $category) {
            $count = 0;
            switch ($category->model) {
                case ('App\Tablecloth'):
                    $count += Tablecloth::where('visibility', 1)->count();
                    break;
                case ('App\Pillow'):
                    $count += Pillow::where('visibility', 1)->count();
                    break;
                case ('App\Prayermat'):
                    $count += Prayermat::where('visibility', 1)->count();
                    break;
                case ('App\Bedcover'):
                    $count += Bedcover::where('visibility', 1)->count();
                    break;
                case ('App\Shoe'):
                    $count += Shoe::where('visibility', 1)->count();
                    break;
            }
            $category['productsCount'] = $count;
        }

        $category = Category::where('title', 'رومیزی')
            ->where('parent_id', '0')
            ->where('active', 1)
            ->first();

        $tableclothsCategories = Category::where('parent_id', $category->id)
            ->where('active', 1)
            ->get();

        $specials = Price::with('priceable')
            ->select(DB::raw('*'))
            ->where('local', 'تومان')
            ->where('offPrice', '>', 0)
            ->get();
        // dd($specials);

        $specials = $specials->filter(function ($item) {
            // dd($item);
            if ($item->priceable == null) {
                return false;
            } else if ($item->priceable->visibility == 0) {
                return false;
            } else
                return true;
        });

        $slideshowImagesB = Slideshow::where('position', 'homeStore-B')
            ->orderby('order', 'asc')
            ->get();

        $slideshows = Slideshow::where('position', 'homeStore-A')
            ->where('visibility', 1)
            ->get();

        $mainVideo = Mainvideo::first();

        $articles = Article::where('is_active', 1)->limit(8)->get();

        return view('shop.shop')
            ->with('articles', $articles)
            ->with('topRequests', $topRequests)
            ->with('slideshowImagesB', $slideshowImagesB)
            ->with('tableclothsCategories', $tableclothsCategories)
            ->with('allCategories', $allCategories)
            ->with('sermehProducts', $sermehProducts)
            ->with('slideshows', $slideshows)
            ->with('newestProducts', $newestProducts)
            ->with('mainVideo', $mainVideo)
            ->with('popups', $popups)
            ->with('agencies', $agencies)
            ->with('specials', $specials)
            ->with('amazings', $amazings);
    }

    private function productModels()
    {
        return [
            Tablecloth::class,
            Pillow::class,
            Prayermat::class,
            Bedcover::class,
            Fabric::class,
            // Shoe::class,
        ];
    }

    private function productRelations()
    {
        return [
            'category',
            'color_design.design',
            'color_design.color',
            'images',
            'prices',
            'comments',
            'favorites',
            'orderitems',
            'grades',
        ];
    }

    private function getNewestProducts($limit = 20)
    {
        $products = collect();

        foreach ($this->productModels() as $modelClass) {
            $items = $modelClass::query()
                ->where('visibility', 1)
                ->with($this->productRelations())
                ->latest('created_at')
                ->take($limit)
                ->get();

            foreach ($items as $item) {
                // برای اینکه در بلید بتوانی مثل قبل $product->sum داشته باشی
                $item->setAttribute('sum', $item->orderitems->sum('count'));
                $item->setAttribute('product_model', $modelClass);
            }

            $products = $products->merge($items);
        }

        return $products
            ->sortByDesc('created_at')
            ->take($limit)
            ->values();
    }

    private function finalPrice($product)
    {
        $price = $product->prices->where('local', 'تومان')->first();

        if (!$price) {
            return 0;
        }

        if ($price->offPrice > 0) {
            if ($price->offType == 'مبلغ') {
                return $price->price - $price->offPrice;
            }

            if ($price->offType == 'درصد') {
                return $price->price - ($price->price * ($price->offPrice / 100));
            }
        }

        return $price->price;
    }

    public function index3()
    {
        return 'hiii';
    }

    public function filter(Request $request)
    {
        // dd($request->all());
        $model = "App\\" . $request->model;
        $condition = $request->condition;
        $query = $model::where('visibility', 1)->get();
        return $query = $query->when($request->col, function ($query) use ($request) {
            $query->where($request->col, $request->value);
        });
    }

    public function about()
    {
        $agencies = Agency::with('city', 'state')->get();

        $grouped = $agencies->groupBy(function ($agency) {
            return optional($agency->state)->map_code;
        });

        $generations = Generation::all();

        $mission = MissionSection::first();

        $productAuthentication = ProductAuthenticitySection::first();

        $certificateSection = CertificateSection::first();

        $trusrSection = TrustSection::first();
        $comments = Comment::orderBy('score', 'desc')->where('status', 1)->take(5)->get();

        $clients = Client::all();
        return view('about', compact('agencies', 'grouped', 'generations', 'mission', 'productAuthentication', 'certificateSection', 'trusrSection', 'comments', 'clients'));
    }

    public function allProducts(Request $request)
    {
        $categories = Category::where('active', 1)
            ->whereIn('model', $this->productModels())
            ->get();

        $designIds = ColorDesign::pluck('design_id')->unique();
        $colorIds = ColorDesign::pluck('color_id')->unique();

        $designs = Design::whereIn('id', $designIds)->where('active', 1)->get();
        $colors = Color::whereIn('id', $colorIds)->get();

        $products = $this->getFilteredProducts($request);

        $selectedCategories = (array) $request->categories;
        $inStock = $request->stock == 1;
        $sort = $request->sort ?? 'newest';
        $view = $request->view ?? 'grid';
        $minPrice = $request->minPrice;
        $maxPrice = $request->maxPrice;
        $searchTerm = $request->search ?? '';

        return view('shop.products-all', compact(
            'products',
            'categories',
            'designs',
            'colors',
            'selectedCategories',
            'inStock',
            'sort',
            'view',
            'minPrice',
            'maxPrice',
            'searchTerm'
        ));
    }

    public function productsFilter(Request $request)
    {
        $products = $this->getFilteredProducts($request);

        return response()->json([
            'html' => view('tablecloth.partials.products', ['tablecloths' => $products])->render(),
        ]);
    }

    private function getFilteredProducts(Request $request)
    {
        $products = collect();

        foreach ($this->productModels() as $modelClass) {
            $query = $modelClass::query()
                ->where('visibility', 1)
                ->with($this->productRelations());

            if ($request->filled('search')) {
                $search = trim($request->search);

                $query->where(function ($q) use ($search) {
                    $q->whereHas('category', function ($q2) use ($search) {
                        $q2->where('title', 'LIKE', "%{$search}%");
                    })
                        ->orWhereHas('color_design.design', function ($q2) use ($search) {
                            $q2->where('title', 'LIKE', "%{$search}%");
                        })
                        ->orWhereHas('color_design.color', function ($q2) use ($search) {
                            $q2->where('color', 'LIKE', "%{$search}%");
                        });
                });
            }

            if ($request->filled('categories')) {
                $query->whereIn('category_id', (array) $request->categories);
            }

            if ($request->filled('designs')) {
                $query->whereHas('color_design.design', function ($q) use ($request) {
                    $q->whereIn('id', (array) $request->designs);
                });
            }

            if ($request->filled('colors')) {
                $query->whereHas('color_design.color', function ($q) use ($request) {
                    $q->whereIn('id', (array) $request->colors);
                });
            }

            if ($request->stock == 1) {
                $query->where('quantity', '>', 0);
            }

            if ($request->onlyOffer == 1) {
                $query->whereHas('prices', function ($q) {
                    $q->where('local', 'تومان')->where('offPrice', '>', 0);
                });
            }

            $products = $products->merge($query->get());
        }

        switch ($request->sort) {
            case 'cheapest':
                $products = $products->sortBy(function ($product) {
                    return $this->finalPrice($product);
                });
                break;

            case 'expensive':
                $products = $products->sortByDesc(function ($product) {
                    return $this->finalPrice($product);
                });
                break;

            case 'popular':
                $products = $products->sortByDesc(function ($product) {
                    return $product->grades->sum('grade');
                });
                break;

            case 'topSales':
                $products = $products->sortByDesc(function ($product) {
                    return $product->orderitems->sum('count');
                });
                break;

            default: // newest
                $products = $products->sortByDesc('created_at');
                break;
        }

        if ($request->minPrice || $request->maxPrice) {
            $min = $request->minPrice ?? 0;
            $max = $request->maxPrice ?? PHP_INT_MAX;

            $products = $products->filter(function ($product) use ($min, $max) {
                $price = $this->finalPrice($product);
                return $price >= $min && $price <= $max;
            });
        }

        $products = $products->values();

        $page = $request->get('page', 1);
        $perPage = 12;
        $items = $products->forPage($page, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $products->count(),
            $perPage,
            $page,
            [
                'path' => route('homeStore.products'),
                'query' => $request->query(),
            ]
        );
    }
}
