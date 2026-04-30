<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/contact",
     *     tags={"Contacto"},
     *     summary="Enviar mensaje de contacto",
     *     description="Envía un mensaje de contacto desde el formulario del frontend al correo del administrador",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"first_name", "last_name", "email", "subject", "message"},
     *             @OA\Property(property="first_name", type="string", example="Juan", description="Nombre del usuario"),
     *             @OA\Property(property="last_name", type="string", example="Pérez", description="Apellido del usuario"),
     *             @OA\Property(property="email", type="string", format="email", example="juan.perez@example.com", description="Correo electrónico del usuario"),
     *             @OA\Property(property="subject", type="string", example="Consulta sobre productos", description="Asunto del mensaje"),
     *             @OA\Property(property="message", type="string", example="Hola, me gustaría obtener más información sobre sus productos...", description="Contenido del mensaje")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Mensaje enviado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Mensaje enviado exitosamente. Nos pondremos en contacto contigo pronto.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Errores de validación",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error de validación"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 @OA\Property(
     *                     property="email",
     *                     type="array",
     *                     @OA\Items(type="string", example="El campo email debe ser una dirección de correo válida.")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error interno del servidor",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error al enviar el mensaje. Por favor, inténtalo de nuevo más tarde.")
     *         )
     *     )
     * )
     */
    public function sendContactMessage(Request $request)
    {
        // Validar los datos de entrada
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:2000',
        ], [
            'first_name.required' => 'El nombre es obligatorio.',
            'first_name.max' => 'El nombre no puede tener más de 100 caracteres.',
            'last_name.required' => 'El apellido es obligatorio.',
            'last_name.max' => 'El apellido no puede tener más de 100 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico debe ser una dirección válida.',
            'email.max' => 'El correo electrónico no puede tener más de 255 caracteres.',
            'subject.required' => 'El asunto es obligatorio.',
            'subject.max' => 'El asunto no puede tener más de 200 caracteres.',
            'message.required' => 'El mensaje es obligatorio.',
            'message.max' => 'El mensaje no puede tener más de 2000 caracteres.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Preparar los datos del contacto
            $contactData = [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'subject' => $request->subject,
                'message' => $request->message,
            ];

            // Enviar el correo al administrador
            Mail::to('admin@nallelyboutique.com')->send(new ContactMessage($contactData));

            return response()->json([
                'success' => true,
                'message' => 'Mensaje enviado exitosamente. Nos pondremos en contacto contigo pronto.'
            ]);

        } catch (\Exception $e) {
            // Log del error para debugging

            return response()->json([
                'success' => false,
                'message' => 'Error al enviar el mensaje. Por favor, inténtalo de nuevo más tarde.'
            ], 500);
        }
    }
}
