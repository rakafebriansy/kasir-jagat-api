# Requirements for Laravel Backend - Finance Reports (Receivables & Payables)

To support advanced searching, filtering, and sorting for Finance Reports (Receivables and Payables) in the Flutter application, the following updates are required on the Laravel backend.

## 1. API Endpoints

### Get Receivables (Piutang)
**Endpoint:** `GET /api/reports/receivables`

**Current Status:** Returns only unpaid receivables.
**Required Updates:**
- Support pagination (`page`, `limit`).
- Support searching by customer name (`q` or `search`).
- Support filtering by status (`status`: `unpaid`, `paid`, `all`). *Crucial: Users want to see settled debts as "Lunas".*
- Support sorting (`sort_by`, `sort_order`).
  - `sort_by`: `amount`, `name`, `created_at`.
  - `sort_order`: `asc`, `desc`.

### Get Payables (Hutang)
**Endpoint:** `GET /api/reports/payables`

**Current Status:** Returns only unpaid payables.
**Required Updates:**
- Support pagination (`page`, `limit`).
- Support searching by supplier name (`q` or `search`).
- Support filtering by status (`status`: `unpaid`, `paid`, `all`). *Crucial: Users want to see settled debts as "Lunas".*
- Support sorting (`sort_by`, `sort_order`).
  - `sort_by`: `amount`, `name`, `created_at`.
  - `sort_order`: `asc`, `desc`.

## 2. Parameter Specifications

| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `q` | string | Search query for customer/supplier name | `?q=budi` |
| `status` | string | Filter by status (`unpaid`, `paid`, `all`) | `?status=all` |
| `sort_by` | string | Field to sort by (`amount`, `name`, `date`) | `?sort_by=amount` |
| `order` | string | Order of sorting (`asc`, `desc`) | `?order=desc` |
| `limit` | int | Number of items per page | `?limit=10` |
| `page` | int | Page number for pagination | `?page=1` |

## 3. Recommended Response Structure (Paginated)

The API should return a paginated response to handle large data sets efficiently.

```json
{
    "success": true,
    "data": [
        {
            "id": "uuid-123",
            "name": "Customer Name",
            "amount": 0.00,
            "original_amount": 1500000.00,
            "status": "paid",
            "reference_number": "REF-001",
            "created_at": "2024-04-20 10:00:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 5,
        "per_page": 10,
        "total": 50
    }
}
```

## 4. Implementation Logic (Laravel Snippet Example)

```php
public function getReceivables(Request $request)
{
    $query = Transaction::query(); // Adjust to your schema

    // Status Filter
    $status = $request->get('status', 'unpaid');
    if ($status === 'unpaid') {
        $query->where('balance', '>', 0);
    } elseif ($status === 'paid') {
        $query->where('balance', '<=', 0);
    }

    // Search
    if ($request->has('q')) {
        $query->whereHas('customer', function($q) use ($request) {
            $q->where('name', 'like', '%' . $request->q . '%');
        });
    }

    // Sort
    $sortBy = $request->get('sort_by', 'amount');
    $order = $request->get('order', 'desc');
    $query->orderBy($sortBy, $order);

    return $query->paginate($request->get('limit', 10));
}
```
