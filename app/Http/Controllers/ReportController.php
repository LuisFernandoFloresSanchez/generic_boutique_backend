<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/reports/sales",
     *     tags={"Reportes"},
     *     summary="Reporte de ventas por período",
     *     @OA\Parameter(
     *         name="period",
     *         in="query",
     *         description="Período de reporte (daily, weekly, monthly, yearly)",
     *         required=true,
     *         @OA\Schema(type="string", enum={"daily", "weekly", "monthly", "yearly"})
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Fecha de inicio (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="Fecha de fin (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Reporte de ventas",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="period", type="string", example="monthly"),
     *                 @OA\Property(property="total_orders", type="integer", example=150),
     *                 @OA\Property(property="total_revenue", type="number", format="float", example=45000.50),
     *                 @OA\Property(property="average_order_value", type="number", format="float", example=300.00),
     *                 @OA\Property(property="sales_data", type="array", @OA\Items(
     *                     @OA\Property(property="period", type="string", example="2024-01"),
     *                     @OA\Property(property="orders_count", type="integer", example=25),
     *                     @OA\Property(property="revenue", type="number", format="float", example=7500.00),
     *                     @OA\Property(property="average_order", type="number", format="float", example=300.00)
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function salesReport(Request $request)
    {
        $request->validate([
            'period' => 'required|in:daily,weekly,monthly,yearly',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $period = $request->period;
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfDay();

        // Configurar el formato de fecha según el período
        switch ($period) {
            case 'daily':
                $dateFormat = '%Y-%m-%d';
                $groupBy = 'DATE(created_at)';
                break;
            case 'weekly':
                $dateFormat = '%Y-%u';
                $groupBy = 'YEARWEEK(created_at)';
                break;
            case 'monthly':
                $dateFormat = '%Y-%m';
                $groupBy = 'DATE_FORMAT(created_at, "%Y-%m")';
                break;
            case 'yearly':
                $dateFormat = '%Y';
                $groupBy = 'YEAR(created_at)';
                break;
        }

        // Obtener datos de ventas
        $salesData = DB::table('orders')
            ->selectRaw("
                DATE_FORMAT(created_at, '{$dateFormat}') as period,
                COUNT(*) as orders_count,
                SUM(total) as revenue,
                AVG(total) as average_order
            ")
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', 'Cancelled')
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '{$dateFormat}')"))
            ->orderBy('period')
            ->get();

        // Calcular totales
        $totalOrders = $salesData->sum('orders_count');
        $totalRevenue = $salesData->sum('revenue');
        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'period' => $period,
                'total_orders' => $totalOrders,
                'total_revenue' => round($totalRevenue, 2),
                'average_order_value' => round($averageOrderValue, 2),
                'sales_data' => $salesData
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/reports/best-selling-products",
     *     tags={"Reportes"},
     *     summary="Reporte de productos más vendidos",
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Número de productos a mostrar",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Fecha de inicio (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="Fecha de fin (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Productos más vendidos",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="product_id", type="integer", example=1),
     *                 @OA\Property(property="product_name", type="string", example="Blusa"),
     *                 @OA\Property(property="brand", type="string", example="H&M"),
     *                 @OA\Property(property="total_quantity_sold", type="integer", example=150),
     *                 @OA\Property(property="total_revenue", type="number", format="float", example=30000.00),
     *                 @OA\Property(property="average_price", type="number", format="float", example=200.00)
     *             ))
     *         )
     *     )
     * )
     */
    public function bestSellingProducts(Request $request)
    {
        $request->validate([
            'limit' => 'nullable|integer|min:1|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $limit = $request->limit ?? 10;
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->subMonths(6)->startOfDay();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfDay();

        $products = DB::table('order_products as op')
            ->join('orders as o', 'op.order_id', '=', 'o.id')
            ->join('size_products as sp', 'op.size_product_id', '=', 'sp.id')
            ->join('products as p', 'sp.product_id', '=', 'p.id')
            ->selectRaw("
                p.id as product_id,
                p.name as product_name,
                p.brand,
                SUM(op.quantity) as total_quantity_sold,
                SUM(op.subtotal) as total_revenue,
                AVG(sp.price) as average_price
            ")
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.status', '!=', 'Cancelled')
            ->groupBy('p.id', 'p.name', 'p.brand')
            ->orderByDesc('total_quantity_sold')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/reports/new-users",
     *     tags={"Reportes"},
     *     summary="Reporte de nuevos usuarios",
     *     @OA\Parameter(
     *         name="period",
     *         in="query",
     *         description="Período de reporte (daily, weekly, monthly, yearly)",
     *         required=true,
     *         @OA\Schema(type="string", enum={"daily", "weekly", "monthly", "yearly"})
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Fecha de inicio (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="Fecha de fin (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Reporte de nuevos usuarios",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="period", type="string", example="monthly"),
     *                 @OA\Property(property="total_new_users", type="integer", example=45),
     *                 @OA\Property(property="growth_rate", type="number", format="float", example=12.5),
     *                 @OA\Property(property="users_data", type="array", @OA\Items(
     *                     @OA\Property(property="period", type="string", example="2024-01"),
     *                     @OA\Property(property="new_users_count", type="integer", example=15),
     *                     @OA\Property(property="active_users", type="integer", example=12)
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function newUsersReport(Request $request)
    {
        $request->validate([
            'period' => 'required|in:daily,weekly,monthly,yearly',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $period = $request->period;
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->subMonths(6)->startOfDay();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfDay();

        // Configurar el formato de fecha según el período
        switch ($period) {
            case 'daily':
                $dateFormat = '%Y-%m-%d';
                $groupBy = 'DATE(created_at)';
                break;
            case 'weekly':
                $dateFormat = '%Y-%u';
                $groupBy = 'YEARWEEK(created_at)';
                break;
            case 'monthly':
                $dateFormat = '%Y-%m';
                $groupBy = 'DATE_FORMAT(created_at, "%Y-%m")';
                break;
            case 'yearly':
                $dateFormat = '%Y';
                $groupBy = 'YEAR(created_at)';
                break;
        }

        // Obtener datos de nuevos usuarios
        $usersData = DB::table('users')
            ->selectRaw("
                DATE_FORMAT(created_at, '{$dateFormat}') as period,
                COUNT(*) as new_users_count,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as active_users
            ")
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('role', 'cliente')
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '{$dateFormat}')"))
            ->orderBy('period')
            ->get();

        // Calcular totales y tasa de crecimiento
        $totalNewUsers = $usersData->sum('new_users_count');
        
        // Calcular tasa de crecimiento comparando con el período anterior
        $periodDuration = $endDate->diffInDays($startDate);
        $previousStartDate = $startDate->copy()->subDays($periodDuration);
        $previousEndDate = $startDate->copy();
        
        $previousPeriodUsers = DB::table('users')
            ->where('role', 'cliente')
            ->whereBetween('created_at', [$previousStartDate, $previousEndDate])
            ->count();
        
        $growthRate = $previousPeriodUsers > 0 
            ? (($totalNewUsers - $previousPeriodUsers) / $previousPeriodUsers) * 100 
            : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'period' => $period,
                'total_new_users' => $totalNewUsers,
                'growth_rate' => round($growthRate, 2),
                'users_data' => $usersData
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/reports/frequent-users",
     *     tags={"Reportes"},
     *     summary="Reporte de usuarios frecuentes",
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Número de usuarios a mostrar",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Fecha de inicio (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="Fecha de fin (YYYY-MM-DD)",
     *         required=false,
     *         @OA\Schema(type="string", format="date")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Usuarios frecuentes",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="users", type="array", @OA\Items(
     *                     @OA\Property(property="user_id", type="integer", example=1),
     *                     @OA\Property(property="user_name", type="string", example="Juan Pérez"),
     *                     @OA\Property(property="user_email", type="string", example="juan@example.com"),
     *                     @OA\Property(property="user_phone", type="string", example="+1234567890"),
     *                     @OA\Property(property="total_orders", type="integer", example=25),
     *                     @OA\Property(property="total_spent", type="number", format="float", example=7500.00),
     *                     @OA\Property(property="average_order_value", type="number", format="float", example=300.00),
     *                     @OA\Property(property="last_order_date", type="string", format="date-time", example="2024-01-15T10:30:00Z")
     *                 )),
     *                 @OA\Property(property="summary", type="object",
     *                     @OA\Property(property="total_users", type="integer", example=10),
     *                     @OA\Property(property="total_orders", type="integer", example=150),
     *                     @OA\Property(property="total_revenue", type="number", format="float", example=45000.00),
     *                     @OA\Property(property="average_order_value", type="number", format="float", example=300.00)
     *                 ),
     *                 @OA\Property(property="period", type="object",
     *                     @OA\Property(property="start_date", type="string", example="2024-01-01"),
     *                     @OA\Property(property="end_date", type="string", example="2024-12-31")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function frequentUsersReport(Request $request)
    {
        $request->validate([
            'limit' => 'nullable|integer|min:1|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $limit = $request->limit ?? 10;
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->startOfDay() : Carbon::now()->subMonths(6)->startOfDay();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->endOfDay() : Carbon::now()->endOfDay();

        // Obtener usuarios frecuentes con información completa
        $users = DB::table('users as u')
            ->join('orders as o', 'u.id', '=', 'o.user_id')
            ->selectRaw("
                u.id as user_id,
                u.name as user_name,
                u.email as user_email,
                u.phone as user_phone,
                COUNT(o.id) as total_orders,
                SUM(o.total) as total_spent,
                AVG(o.total) as average_order_value,
                MAX(o.created_at) as last_order_date
            ")
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.status', '!=', 'Cancelled')
            ->where('u.role', 'cliente')
            ->groupBy('u.id', 'u.name', 'u.email', 'u.phone')
            ->orderByDesc('total_orders')
            ->limit($limit)
            ->get();

        // Calcular estadísticas adicionales
        $totalRevenue = $users->sum('total_spent');
        $totalOrders = $users->sum('total_orders');
        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $users,
                'summary' => [
                    'total_users' => $users->count(),
                    'total_orders' => $totalOrders,
                    'total_revenue' => $totalRevenue,
                    'average_order_value' => round($averageOrderValue, 2)
                ],
                'period' => [
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d')
                ]
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/reports/dashboard-summary",
     *     tags={"Reportes"},
     *     summary="Resumen del dashboard con estadísticas generales",
     *     @OA\Parameter(
     *         name="period",
     *         in="query",
     *         description="Período de reporte (today, week, month, year)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"today", "week", "month", "year"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Resumen del dashboard",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="period", type="string", example="month"),
     *                 @OA\Property(property="total_orders", type="integer", example=150),
     *                 @OA\Property(property="total_revenue", type="number", format="float", example=45000.50),
     *                 @OA\Property(property="new_users", type="integer", example=25),
     *                 @OA\Property(property="active_products", type="integer", example=120),
     *                 @OA\Property(property="average_order_value", type="number", format="float", example=300.00),
     *                 @OA\Property(property="top_selling_product", type="object",
     *                     @OA\Property(property="name", type="string", example="Blusa"),
     *                     @OA\Property(property="quantity_sold", type="integer", example=45)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function dashboardSummary(Request $request)
    {
        $request->validate([
            'period' => 'nullable|in:today,week,month,year',
        ]);

        $period = $request->period ?? 'month';
        
        // Configurar fechas según el período
        switch ($period) {
            case 'today':
                $startDate = Carbon::today()->startOfDay();
                $endDate = Carbon::today()->endOfDay();
                break;
            case 'week':
                $startDate = Carbon::now()->startOfWeek();
                $endDate = Carbon::now()->endOfWeek();
                break;
            case 'month':
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
            case 'year':
                $startDate = Carbon::now()->startOfYear();
                $endDate = Carbon::now()->endOfYear();
                break;
        }

        // Estadísticas de órdenes
        $orderStats = DB::table('orders')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', 'Cancelled')
            ->selectRaw("
                COUNT(*) as total_orders,
                SUM(total) as total_revenue,
                AVG(total) as average_order_value
            ")
            ->first();

        // Nuevos usuarios
        $newUsers = DB::table('users')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('role', 'cliente')
            ->count();

        // Productos activos
        $activeProducts = DB::table('products')
            ->where('status', 1)
            ->count();

        // Producto más vendido
        $topProduct = DB::table('order_products as op')
            ->join('orders as o', 'op.order_id', '=', 'o.id')
            ->join('size_products as sp', 'op.size_product_id', '=', 'sp.id')
            ->join('products as p', 'sp.product_id', '=', 'p.id')
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->where('o.status', '!=', 'Cancelled')
            ->selectRaw("
                p.name,
                SUM(op.quantity) as quantity_sold
            ")
            ->groupBy('p.id', 'p.name')
            ->orderByDesc('quantity_sold')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => $period,
                'total_orders' => $orderStats->total_orders ?? 0,
                'total_revenue' => round($orderStats->total_revenue ?? 0, 2),
                'new_users' => $newUsers,
                'active_products' => $activeProducts,
                'average_order_value' => round($orderStats->average_order_value ?? 0, 2),
                'top_selling_product' => $topProduct ? [
                    'name' => $topProduct->name,
                    'quantity_sold' => $topProduct->quantity_sold
                ] : null
            ]
        ]);
    }
}
