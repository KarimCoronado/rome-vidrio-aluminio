<?php

namespace App\Http\Requests;

use App\Models\Material;
use App\Models\Quote;
use App\Services\Catalogo;
use App\Services\Cotizador;
use App\Services\FotosDeCotizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Valida una cotización con una o varias líneas. Aquí no existe ningún campo de precio ni de total:
 * el precio lo calcula el servidor (CotizacionService) y lo que llegue por esos nombres se ignora.
 */
class StoreQuoteRequest extends FormRequest
{
    public const MAX_LINEAS = 10;

    public const MAX_PIEZAS = 99;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Quote::class) ?? false;
    }

    /**
     * Reglas que valen para cualquier línea. Lo que depende del producto (forma, medidas, material,
     * marco, instalación) se revisa en after(), porque cada categoría pide cosas distintas.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $medidas = config('catalogo.medidas');
        $medida = ['nullable', 'integer', 'min:'.$medidas['minimo_cm'], 'max:'.$medidas['lado_largo_maximo_cm']];

        return [
            'notes' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:'.FotosDeCotizacion::MAX_FOTOS],
            'photos.*' => FotosDeCotizacion::REGLAS_DE_ARCHIVO,
            'lines' => ['required', 'array', 'min:1', 'max:'.self::MAX_LINEAS],
            'lines.*' => ['array'],
            'lines.*.category' => ['required', Rule::in(array_keys(Catalogo::categorias()))],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_PIEZAS],
            'lines.*.notes' => ['nullable', 'string', 'max:255'],
            'lines.*.shape' => ['nullable', Rule::in(array_keys(config('catalogo.formas')))],
            'lines.*.width_cm' => $medida,
            'lines.*.height_cm' => $medida,
            'lines.*.material_id' => ['nullable', 'integer'],
            'lines.*.frame_line' => ['nullable', Rule::in(array_keys(config('precios.marcos')))],
            'lines.*.frame_tone' => ['nullable', Rule::in(array_keys(config('catalogo.tonos_marco')))],
            'lines.*.installed' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $lineas = $this->input('lines');

            if (! is_array($lineas)) {
                return;
            }

            $materiales = null;

            foreach ($lineas as $i => $linea) {
                if (! is_array($linea) || $validator->errors()->has("lines.{$i}.category")) {
                    continue;
                }

                $categoria = Catalogo::categoria((string) ($linea['category'] ?? ''));

                if ($categoria === null) {
                    continue;
                }

                if (Catalogo::esAutomatica($categoria)) {
                    $materiales ??= Catalogo::materialesCotizables();
                    $this->revisarLineaConPrecioAutomatico($validator, $i, $linea, $categoria, $materiales);
                } else {
                    $this->revisarLineaConAsesor($validator, $i, $linea);
                }
            }
        }];
    }

    /**
     * Espejos, marcos y policarbonato: hay que dar forma, medidas y material, y marco o instalación según el producto.
     *
     * @param  Collection<int, Material>  $materiales
     */
    private function revisarLineaConPrecioAutomatico(Validator $validator, int|string $i, array $linea, array $categoria, Collection $materiales): void
    {
        $errores = $validator->errors();
        $falla = fn (string $campo) => $errores->has("lines.{$i}.{$campo}");
        $error = fn (string $campo, string $mensaje) => $errores->add("lines.{$i}.{$campo}", $mensaje);
        $vacio = fn (string $campo) => ! isset($linea[$campo]) || $linea[$campo] === '';

        // Forma
        $forma = $vacio('shape') ? null : (string) $linea['shape'];

        if ($forma === null) {
            $error('shape', 'Elige la forma de la pieza.');
        } elseif (! $falla('shape') && ! in_array($forma, $categoria['formas'] ?? [], true)) {
            $error('shape', "Esa forma no está disponible para {$categoria['nombre']}.");
        }

        // Medidas
        $unaMedida = in_array($forma, Cotizador::FORMAS_DE_UNA_MEDIDA, true);
        $medidas = config('catalogo.medidas');

        if ($vacio('width_cm')) {
            $error('width_cm', match ($forma) {
                'cuadrado' => 'Escribe el lado de la pieza.',
                'circulo' => 'Escribe el diámetro de la pieza.',
                default => 'Escribe el ancho de la pieza.',
            });
        }

        if (! $unaMedida && $vacio('height_cm')) {
            $error('height_cm', 'Escribe el alto de la pieza.');
        }

        if (! $falla('width_cm') && ! $falla('height_cm') && ! $vacio('width_cm') && ($unaMedida || ! $vacio('height_cm'))) {
            $ancho = (int) $linea['width_cm'];
            $alto = $unaMedida ? $ancho : (int) $linea['height_cm'];
            $corto = min($ancho, $alto);
            $largo = max($ancho, $alto);

            if ($corto > $medidas['lado_corto_maximo_cm'] || $largo > $medidas['lado_largo_maximo_cm']) {
                $error('width_cm', $unaMedida
                    ? "La medida máxima es {$medidas['lado_corto_maximo_cm']} cm."
                    : "Las hojas miden {$medidas['lado_corto_maximo_cm']} × {$medidas['lado_largo_maximo_cm']} cm: el lado corto no puede pasar de {$medidas['lado_corto_maximo_cm']} cm ni el largo de {$medidas['lado_largo_maximo_cm']} cm.");
            }
        }

        // Material: tiene que estar disponible y ser del tipo que admite la categoría.
        if ($vacio('material_id')) {
            $error('material_id', 'Elige el material.');
        } elseif (! $falla('material_id')) {
            $material = $materiales->get((int) $linea['material_id']);

            if ($material === null || ! Catalogo::materialSirveParaCategoria($material, $categoria)) {
                $error('material_id', 'Ese material no está disponible para este producto.');
            }
        }

        // Marco
        $reglaMarco = $categoria['marco'] ?? 'no';
        $lineaMarco = $vacio('frame_line') ? null : (string) $linea['frame_line'];

        if ($reglaMarco === 'no') {
            if ($lineaMarco !== null) {
                $error('frame_line', 'Este producto no lleva marco.');
            }
        } else {
            if ($reglaMarco === 'obligatorio' && $lineaMarco === null) {
                $error('frame_line', 'Elige la línea de marco.');
            }

            if ($lineaMarco !== null && $forma !== null && ! in_array($forma, Cotizador::FORMAS_CON_MARCO, true)) {
                $error('frame_line', 'Los marcos solo se pueden usar en formas rectas: cuadrado o rectángulo.');
            }

            if ($lineaMarco !== null && $vacio('frame_tone')) {
                $error('frame_tone', 'Elige el tono del marco.');
            }
        }

        // Instalación
        $quiereInstalacion = filter_var($linea['installed'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($quiereInstalacion && ! ($categoria['instalacion'] ?? false)) {
            $error('installed', 'Este producto no se cotiza con instalación.');
        }
    }

    /** Mosquiteros, puertas y canceles de baño, ventanas: el taller pone el precio, así que hay que contarle qué se necesita. */
    private function revisarLineaConAsesor(Validator $validator, int|string $i, array $linea): void
    {
        $errores = $validator->errors();
        $vacio = fn (string $campo) => ! isset($linea[$campo]) || $linea[$campo] === '';

        if ($vacio('notes')) {
            $errores->add("lines.{$i}.notes", 'Cuéntanos qué necesitas: tipo, color, medidas aproximadas o lo que tengas claro.');
        }

        // Las medidas aproximadas son opcionales, pero a medias no sirven.
        if ($vacio('width_cm') xor $vacio('height_cm')) {
            $errores->add($vacio('width_cm') ? "lines.{$i}.width_cm" : "lines.{$i}.height_cm", 'Si das una medida aproximada, escribe el ancho y el alto.');
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $medidas = config('catalogo.medidas');

        return [
            'notes.max' => 'Las notas no pueden pasar de 1000 caracteres.',
            'photos.array' => 'Las fotos no son válidas.',
            'photos.max' => 'Puedes adjuntar hasta :max fotos por cotización.',
            'photos.*.file' => 'No pudimos subir una de las fotos. Revisa que sea JPG o PNG y que no pese más de 2 MB.',
            // Es la regla que salta cuando el archivo pasa de upload_max_filesize: PHP lo descarta antes de que "max" se ejecute.
            'photos.*.uploaded' => 'No pudimos subir una de las fotos. Revisa que sea JPG o PNG y que no pese más de 2 MB.',
            'photos.*.image' => 'Solo se aceptan fotos JPG o PNG.',
            'photos.*.mimes' => 'Solo se aceptan fotos JPG o PNG.',
            'photos.*.max' => 'Cada foto puede pesar hasta 2 MB.',
            'lines.required' => 'Agrega al menos un producto a la cotización.',
            'lines.array' => 'Los productos de la cotización no son válidos.',
            'lines.min' => 'Agrega al menos un producto a la cotización.',
            'lines.max' => 'Una cotización admite hasta :max productos. Si necesitas más, haz otra cotización.',
            'lines.*.array' => 'Uno de los productos no es válido.',
            'lines.*.category.required' => 'Elige el producto.',
            'lines.*.category.in' => 'El producto elegido no existe.',
            'lines.*.quantity.required' => 'Indica cuántas piezas necesitas.',
            'lines.*.quantity.integer' => 'Las piezas deben ser un número entero.',
            'lines.*.quantity.min' => 'Pide al menos 1 pieza.',
            'lines.*.quantity.max' => 'Por línea puedes pedir hasta :max piezas.',
            'lines.*.notes.max' => 'Las notas de cada producto no pueden pasar de 255 caracteres.',
            'lines.*.shape.in' => 'La forma elegida no existe.',
            'lines.*.width_cm.integer' => 'La medida debe ser un número entero, en centímetros.',
            'lines.*.width_cm.min' => "La medida mínima es {$medidas['minimo_cm']} cm.",
            'lines.*.width_cm.max' => "La medida máxima es {$medidas['lado_largo_maximo_cm']} cm.",
            'lines.*.height_cm.integer' => 'La medida debe ser un número entero, en centímetros.',
            'lines.*.height_cm.min' => "La medida mínima es {$medidas['minimo_cm']} cm.",
            'lines.*.height_cm.max' => "La medida máxima es {$medidas['lado_largo_maximo_cm']} cm.",
            'lines.*.material_id.integer' => 'El material elegido no es válido.',
            'lines.*.frame_line.in' => 'La línea de marco elegida no existe.',
            'lines.*.frame_tone.in' => 'El tono de marco elegido no existe.',
            'lines.*.installed.boolean' => 'La opción de instalación no es válida.',
        ];
    }
}
