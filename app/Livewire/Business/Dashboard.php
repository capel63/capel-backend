<?php

namespace App\Livewire\Business;

use App\Livewire\Business\Concerns\BusinessContext;
use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Dashboard extends Component
{
    use BusinessContext;

    public function render()
    {
        $business = Business::findOrFail($this->businessId());

        $products = Product::where('business_id', $business->id)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $variations = DB::table('business_variations')->where('business_id', $business->id)->whereNull('deletedAt')
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        $recent = Product::where('business_id', $business->id)
            ->with(['variants:id,product_id,mrp,salePrice'])
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'name', 'sku', 'productType', 'mrp', 'salePrice', 'status', 'createdAt'])
            ->map(function (Product $product) {
                $variable = $product->productType === 'VARIABLE' && $product->variants->isNotEmpty();
                $mrps = $variable ? $product->variants->pluck('mrp')->map(fn ($v) => (float) $v) : collect($product->mrp ? [(float) $product->mrp] : []);
                $sales = $variable ? $product->variants->pluck('salePrice')->map(fn ($v) => (float) $v) : collect($product->salePrice ? [(float) $product->salePrice] : []);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'variable' => $variable,
                    'mrp' => (float) $product->mrp,
                    'salePrice' => (float) $product->salePrice,
                    'sale' => (float) ($product->salePrice ?: $product->mrp),
                    'minMrp' => $mrps->min(), 'maxMrp' => $mrps->max(),
                    'minSale' => $sales->min(), 'maxSale' => $sales->max(),
                    'status' => (int) $product->status,
                    'createdAt' => $product->createdAt,
                ];
            });

        return view('livewire.business.dashboard', [
            'business' => $business,
            'metrics' => [
                'products' => ['total' => (int) $products->sum(), 'active' => (int) ($products[1] ?? 0)],
                'variations' => ['total' => (int) $variations->sum(), 'active' => (int) ($variations[1] ?? 0)],
                'users' => BusinessUser::where('business_id', $business->id)->count(),
            ],
            'recent' => $recent,
            'base' => $this->base(),
        ])->layout($this->panelLayout())->title(__('Capel - Business Dashboard'));
    }
}
