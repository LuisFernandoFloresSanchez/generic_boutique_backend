<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualización de Pedido - Nallely Boutique</title>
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
        
        .status-update-box {
            background: linear-gradient(135deg, #fbe584 0%, #ffffff 100%);
            border: 2px solid #997404;
            border-radius: 10px;
            padding: 25px;
            margin: 20px 0;
            text-align: center;
        }
        
        .order-number {
            font-size: 24px;
            font-weight: bold;
            color: #997404;
            margin-bottom: 15px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 12px 25px;
            border-radius: 25px;
            font-size: 18px;
            font-weight: bold;
            margin: 15px 0;
        }
        
        .status-preparando {
            background-color: #ffc107;
            color: #000000;
        }
        
        .status-en-transito {
            background-color: #007bff;
            color: #ffffff;
        }
        
        .status-entregado {
            background-color: #28a745;
            color: #ffffff;
        }
        
        .status-cancelado {
            background-color: #dc3545;
            color: #ffffff;
        }
        
        .status-pendiente {
            background-color: #6c757d;
            color: #ffffff;
        }
        
        .tracking-info {
            background-color: #ffffff;
            border: 2px solid #997404;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .tracking-title {
            font-weight: bold;
            color: #997404;
            font-size: 18px;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .tracking-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 15px;
        }
        
        .tracking-item {
            background-color: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            border-left: 4px solid #997404;
        }
        
        .tracking-label {
            font-weight: bold;
            color: #997404;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .tracking-value {
            color: #000000;
            font-size: 16px;
            word-break: break-word;
        }
        
        .message-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .message-title {
            font-weight: bold;
            color: #997404;
            font-size: 18px;
            margin-bottom: 15px;
        }
        
        .message-content {
            color: #000000;
            line-height: 1.5;
        }
        
        .cta-section {
            background: linear-gradient(135deg, #997404 0%, #fbe584 100%);
            color: #000000;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
            border-radius: 8px;
        }
        
        .cta-button {
            display: inline-block;
            background-color: #000000;
            color: #fbe584;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 10px;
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
        
        @media (max-width: 600px) {
            .email-container {
                margin: 10px;
            }
            
            .tracking-details {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 24px;
            }
            
            .status-badge {
                font-size: 16px;
                padding: 10px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <h1>📦 Actualización de tu Pedido</h1>
            <p>Te informamos sobre el estado de tu compra</p>
        </div>
        
        <!-- Content -->
        <div class="content">
            <div class="status-update-box">
                <div class="order-number">
                    Pedido #{{ $order->id }}
                </div>
                
                <div class="status-badge status-{{ strtolower(str_replace(' ', '-', $statusInSpanish)) }}">
                    {{ $statusInSpanish }}
                </div>
            </div>
            
            <!-- Status-specific content -->
            @if($statusInSpanish === 'Preparando')
                <div class="message-section">
                    <div class="message-title">🔍 Tu pedido está siendo preparado</div>
                    <div class="message-content">
                        ¡Excelentes noticias! Hemos comenzado a preparar tu pedido. Nuestro equipo está seleccionando cuidadosamente tus productos y preparando todo para el envío.
                        <br><br>
                        <strong>¿Qué sigue?</strong>
                        <ul>
                            <li>✅ Verificación de productos</li>
                            <li>📦 Empaquetado cuidadoso</li>
                            <li>🚚 Coordinación con la paquetería</li>
                            <li>📧 Te notificaremos cuando esté en camino</li>
                        </ul>
                    </div>
                </div>
                
            @elseif($statusInSpanish === 'En tránsito')
                <div class="message-section">
                    <div class="message-title">🚚 Tu pedido ya está en camino</div>
                    <div class="message-content">
                        ¡Tu pedido ha sido enviado! Ya está en manos de la paquetería y en camino hacia ti.
                        <br><br>
                        Puedes rastrear tu envío con la información que te proporcionamos a continuación.
                    </div>
                </div>
                
                @if($trackingName || $trackingNumber)
                <div class="tracking-info">
                    <div class="tracking-title">📍 Información de Rastreo</div>
                    <div class="tracking-details">
                        @if($trackingName)
                        <div class="tracking-item">
                            <div class="tracking-label">Paquetería</div>
                            <div class="tracking-value">{{ $trackingName }}</div>
                        </div>
                        @endif
                        
                        @if($trackingNumber)
                        <div class="tracking-item">
                            <div class="tracking-label">Número de Guía</div>
                            <div class="tracking-value">{{ $trackingNumber }}</div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
                
            @elseif($statusInSpanish === 'Entregado')
                <div class="message-section">
                    <div class="message-title">🎉 ¡Tu pedido ha sido entregado!</div>
                    <div class="message-content">
                        ¡Esperamos que disfrutes tus nuevos productos de Nallely Boutique!
                        <br><br>
                        Tu opinión es muy importante para nosotros. Te invitamos a calificar tus productos y compartir tu experiencia.
                    </div>
                </div>
                
                <div class="cta-section">
                    <strong>¿Te gustaron tus productos?</strong>
                    <br>
                    <a href="https://nallelyboutique.com" class="cta-button">Calificar Productos</a>
                    <br>
                    <small style="margin-top: 10px; display: block;">¡Tu opinión nos ayuda a mejorar!</small>
                </div>
                
            @elseif($statusInSpanish === 'Cancelado')
                <div class="message-section">
                    <div class="message-title">❌ Tu pedido ha sido cancelado</div>
                    <div class="message-content">
                        Lamentamos informarte que tu pedido ha sido cancelado.
                        <br><br>
                        <strong>¿Necesitas un reembolso?</strong>
                        <br>
                        Si realizaste el pago y necesitas un reembolso, nuestro equipo se estará comunicando contigo directamente para gestionar el proceso.
                        <br><br>
                        Si tienes alguna pregunta, no dudes en contactarnos.
                    </div>
                </div>
            @endif
            
            <div style="margin-top: 30px; padding: 20px; background-color: #f8f9fa; border-radius: 8px; text-align: center;">
                <p style="margin: 0; color: #666666;">
                    Si tienes alguna pregunta sobre tu pedido, no dudes en contactarnos.
                </p>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <h3>NALLELY BOUTIQUE</h3>
            <p>Tu estilo, nuestra pasión</p>
            <div class="contact-info">
                <p>📧 Contacto: boutique_marte@hotmail.com</p>
                <p>📱 Teléfono: 868 265 3942</p>
            </div>
            <p>🕐 Fecha de actualización: {{ date('d/m/Y H:i:s') }}</p>
        </div>
    </div>
</body>
</html>
