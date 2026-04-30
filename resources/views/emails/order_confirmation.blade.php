<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación de Pedido - Nallely Boutique</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #000000;
            max-width: 650px;
            margin: 0 auto;
            padding: 0;
            background-color: #f8f9fa;
        }
        
        .email-container {
            background-color: #ffffff;
            margin: 20px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .header {
            background: linear-gradient(135deg, #997404 0%, #fbe584 100%);
            color: #000000;
            padding: 30px 20px;
            text-align: center;
            position: relative;
        }
        
        .header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #000000;
        }
        
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
        }
        
        .header p {
            margin: 10px 0 0 0;
            font-size: 16px;
            opacity: 0.9;
        }
        
        .content {
            padding: 30px 20px;
        }
        
        .greeting {
            font-size: 18px;
            color: #000000;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .order-summary {
            background: linear-gradient(135deg, #fbe584 0%, #ffffff 100%);
            border: 2px solid #997404;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .order-number {
            font-size: 24px;
            font-weight: bold;
            color: #997404;
            text-align: center;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #ffffff;
            border-radius: 8px;
            border: 2px solid #997404;
        }
        
        .order-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 20px 0;
        }
        
        .detail-item {
            background-color: #ffffff;
            padding: 12px;
            border-radius: 6px;
            border-left: 4px solid #997404;
        }
        
        .detail-label {
            font-weight: bold;
            color: #997404;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .detail-value {
            color: #000000;
            font-size: 16px;
        }
        
        .products-section {
            margin: 30px 0;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: bold;
            color: #997404;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #fbe584;
        }
        
        .product-item {
            background-color: #ffffff;
            border: 1px solid #fbe584;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 25px;
        }
        
        .product-image-container {
            flex-shrink: 0;
            margin-right: 5px;
        }
        
        .product-image {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #997404;
            display: block;
            max-width: 80px;
            max-height: 80px;
        }
        
        .product-info {
            flex: 1;
            padding-top: 5px;
        }
        
        .product-name {
            font-weight: bold;
            color: #000000;
            font-size: 16px;
            margin-bottom: 8px;
        }
        
        .product-details {
            color: #666666;
            font-size: 14px;
            margin-bottom: 8px;
            line-height: 1.4;
        }
        
        .product-price {
            color: #997404;
            font-weight: bold;
            font-size: 16px;
        }
        
        .totals-section {
            background: linear-gradient(135deg, #000000 0%, #333333 100%);
            color: #000000;
            padding: 20px;
            border-radius: 10px;
            margin: 30px 0;
        }
        
        .total-line {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #444444;
            background-color: #ffffff;
            padding: 12px 15px;
            margin-bottom: 5px;
            border-radius: 5px;
            color: #000000;
        }
        
        .total-line:last-child {
            border-bottom: none;
            font-size: 20px;
            font-weight: bold;
            color: #000000;
            padding: 15px;
            margin-top: 10px;
            border: 2px solid #997404;
            background-color: #fbe584;
        }
        
        .shipping-info {
            background-color: #f8f9fa;
            border: 1px solid #997404;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .shipping-title {
            font-weight: bold;
            color: #997404;
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .shipping-address {
            color: #000000;
            line-height: 1.4;
        }
        
        .footer {
            background-color: #000000;
            color: #fbe584;
            padding: 25px 20px;
            text-align: center;
        }
        
        .footer h3 {
            margin: 0 0 15px 0;
            color: #fbe584;
        }
        
        .footer p {
            margin: 5px 0;
            font-size: 14px;
        }
        
        .contact-info {
            margin: 10px 0;
        }
        
        .thank-you {
            background: linear-gradient(135deg, #997404 0%, #fbe584 100%);
            color: #000000;
            padding: 20px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin: 20px 0;
            border-radius: 8px;
        }
        
        @media (max-width: 600px) {
            .email-container {
                margin: 10px;
            }
            
            .order-details {
                grid-template-columns: 1fr;
            }
            
            .product-item {
                flex-direction: column;
                text-align: center;
            }
            
            .total-line {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <h1>¡Gracias por tu compra!</h1>
            <p>Tu pedido ha sido confirmado exitosamente</p>
        </div>
        
        <!-- Content -->
        <div class="content">
            <div class="greeting">
                ¡Hola! 👋
            </div>
            
            <p>Estamos emocionados de confirmar que hemos recibido tu pedido. A continuación encontrarás todos los detalles de tu compra:</p>
            
            <!-- Order Summary -->
            <div class="order-summary">
                <div class="order-number">
                    📦 Pedido #{{ $order->id }}
                </div>
                
                <div class="order-details">
                    <div class="detail-item">
                        <div class="detail-label">📅 Fecha del pedido</div>
                        <div class="detail-value">{{ \Carbon\Carbon::parse($order->order_date)->format('d/m/Y H:i') }}</div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">📍 Estado</div>
                        <div class="detail-value">{{ $order->status }}</div>
                    </div>
                    
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <div class="detail-label">📧 Email</div>
                        <div class="detail-value">{{ $userEmail }}</div>
                    </div>
                </div>
            </div>
            
            <!-- Shipping Address -->
            <div class="shipping-info">
                <div class="shipping-title">🚛 Dirección de envío:</div>
                <div class="shipping-address">{{ $order->shipping_address }}</div>
            </div>
            
            <!-- Products -->
            <div class="products-section">
                <div class="section-title">🛍️ Productos en tu pedido</div>
                
                @foreach($orderProducts as $product)
                <div class="product-item">
                    <div class="product-image-container">
                        @if(isset($product['image']) && $product['image'])
                            <img src="{{ $product['image'] }}" alt="{{ $product['product_name'] }}" class="product-image" style="display: block; width: 80px; height: 80px;">
                        @elseif(isset($product['images']) && is_array($product['images']) && count($product['images']) > 0)
                            <img src="{{ $product['images'][0] }}" alt="{{ $product['product_name'] }}" class="product-image" style="display: block; width: 80px; height: 80px;">
                        @else
                            <div class="product-image" style="background-color: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999; width: 80px; height: 80px;">
                                📷
                            </div>
                        @endif
                    </div>
                    
                    <div class="product-info">
                        <div class="product-name">{{ $product['product_name'] }}</div>
                        <div class="product-details">
                            <strong>Marca:</strong> {{ $product['product_brand'] }}<br>
                            <strong>Talla:</strong> {{ $product['size'] }}<br>
                            <strong>Color:</strong> {{ $product['color'] }}<br>
                            <strong>Cantidad:</strong> {{ $product['quantity'] }}
                        </div>
                        <div class="product-price">${{ number_format($product['subtotal'], 2) }}</div>
                    </div>
                </div>
                @endforeach
            </div>
            
            <!-- Totals -->
            <div class="totals-section">
                <div class="total-line">
                    <span>Subtotal de productos:</span>
                    <span>${{ number_format($order->subtotal ?? 0, 2) }}</span>
                </div>
                <div class="total-line">
                    <span>Costo de envío:</span>
                    <span>${{ number_format($order->shipping_cost ?? 0, 2) }}</span>
                </div>
                <div class="total-line">
                    <span>💰 TOTAL:</span>
                    <span>${{ number_format($order->total, 2) }}</span>
                </div>
            </div>
            
            <!-- Thank You Message -->
            <div class="thank-you">
                ✨ ¡Gracias por confiar en Nallely Boutique! ✨
            </div>
            
            <p>Te notificaremos por correo electrónico cuando tu pedido sea enviado. Si tienes alguna pregunta sobre tu pedido, no dudes en contactarnos.</p>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <h3>NALLELY BOUTIQUE</h3>
            <p>Tu estilo, nuestra pasión</p>
            <div class="contact-info">
                <p>📧 Contacto: boutique_marte@hotmail.com</p>
                <p>📱 Teléfono: 868 265 3942</p>
            </div>
            <p>🕐 Fecha de compra: {{ date('d/m/Y H:i:s') }}</p>
        </div>
    </div>
</body>
</html>
