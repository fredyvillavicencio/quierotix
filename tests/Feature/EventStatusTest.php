<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventStatusTest extends TestCase
{
    use RefreshDatabase;

    private function createEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'codigo_evento' => 'evento-'.Str::lower(Str::random(10)),
            'nombre' => 'Evento de Prueba',
            'fecha' => '2031-03-10',
            'hora' => '18:00:00',
            'lugar' => 'Salón Principal',
            'direccion' => 'Avenida Principal 100',
            'precio' => 100,
        ], $overrides));
    }

    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'codigo_evento' => 'evento-'.Str::lower(Str::random(10)),
            'nombre' => 'Evento Administrado',
            'fecha' => '2031-02-20',
            'hora' => '19:30',
            'lugar' => 'Centro de Convenciones',
            'direccion' => 'Calle Principal 200',
            'precio' => '150.50',
            'estado' => Event::ESTADO_ACTIVO,
        ], $overrides);
    }

    public function test_events_default_to_active_status(): void
    {
        $event = $this->createEvent(['codigo_evento' => 'evento-estado-default']);

        $this->assertSame(Event::ESTADO_ACTIVO, $event->estado);
        $this->assertTrue($event->isActivo());
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'estado' => Event::ESTADO_ACTIVO,
        ]);
    }

    public function test_admin_can_create_an_inactive_event(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->post(route('admin.events.store'), $this->eventPayload([
                'codigo_evento' => 'evento-estado-admin',
                'estado' => Event::ESTADO_INACTIVO,
            ]))
            ->assertRedirect();

        $event = Event::where('codigo_evento', 'evento-estado-admin')->firstOrFail();

        $this->assertSame(Event::ESTADO_INACTIVO, $event->estado);
        $this->assertFalse($event->isActivo());
    }

    public function test_admin_can_update_event_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $event = $this->createEvent(['codigo_evento' => 'evento-estado-update']);

        $this->actingAs($admin)
            ->put(route('admin.events.update', $event), $this->eventPayload([
                'codigo_evento' => $event->codigo_evento,
                'estado' => Event::ESTADO_INACTIVO,
            ]))
            ->assertRedirect(route('admin.events.show', $event));

        $this->assertSame(Event::ESTADO_INACTIVO, $event->fresh()->estado);
    }

    public function test_admin_update_without_status_preserves_the_current_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $event = $this->createEvent([
            'codigo_evento' => 'evento-estado-preserved',
            'estado' => Event::ESTADO_INACTIVO,
        ]);

        $payload = $this->eventPayload(['codigo_evento' => $event->codigo_evento]);
        unset($payload['estado']);

        $this->actingAs($admin)
            ->put(route('admin.events.update', $event), $payload)
            ->assertRedirect(route('admin.events.show', $event));

        $this->assertSame(Event::ESTADO_INACTIVO, $event->fresh()->estado);
    }

    public function test_admin_cannot_create_an_event_with_an_invalid_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->from(route('admin.events.create'))
            ->post(route('admin.events.store'), $this->eventPayload([
                'estado' => 'archivado',
            ]))
            ->assertRedirect(route('admin.events.create'))
            ->assertSessionHasErrors('estado');
    }

    public function test_admin_create_and_edit_forms_show_the_status_selector(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $event = $this->createEvent([
            'codigo_evento' => 'evento-estado-form',
            'estado' => Event::ESTADO_INACTIVO,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.create'))
            ->assertOk()
            ->assertSee('name="estado"', false)
            ->assertSee('<option value="activo" selected', false);

        $this->actingAs($admin)
            ->get(route('admin.events.edit', $event))
            ->assertOk()
            ->assertSee('name="estado"', false)
            ->assertSee('<option value="inactivo" selected', false);
    }

    public function test_admin_event_views_display_the_manual_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->createEvent([
            'codigo_evento' => 'evento-estado-list-active',
            'nombre' => 'Evento Lista Activo',
            'estado' => Event::ESTADO_ACTIVO,
        ]);

        $inactive = $this->createEvent([
            'codigo_evento' => 'evento-estado-list-inactive',
            'nombre' => 'Evento Lista Inactivo',
            'estado' => Event::ESTADO_INACTIVO,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee('class="badge badge-active"', false)
            ->assertSee('class="badge badge-inactive"', false)
            ->assertSeeText('Inactivo');

        $this->actingAs($admin)
            ->get(route('admin.events.show', $inactive))
            ->assertOk()
            ->assertSeeText('Inactivo');
    }

    public function test_home_only_lists_active_events(): void
    {
        $active = $this->createEvent([
            'codigo_evento' => 'evento-estado-active',
            'nombre' => 'Evento Activo Visible',
            'estado' => Event::ESTADO_ACTIVO,
        ]);

        $inactive = $this->createEvent([
            'codigo_evento' => 'evento-estado-inactive',
            'nombre' => 'Evento Inactivo Oculto',
            'estado' => Event::ESTADO_INACTIVO,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText($active->nombre)
            ->assertDontSeeText($inactive->nombre);
    }

    public function test_inactive_event_detail_and_purchase_are_not_publicly_accessible(): void
    {
        $inactive = $this->createEvent([
            'codigo_evento' => 'evento-estado-private',
            'estado' => Event::ESTADO_INACTIVO,
        ]);

        $this->get(route('events.public.show', $inactive))->assertNotFound();
        $this->get(route('events.public.purchase.create', $inactive))->assertNotFound();
        $this->post(route('events.public.purchase.store', $inactive), [])->assertNotFound();
    }
}
