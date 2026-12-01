<div>
    <h1>Salles fermées</h1>

    <ul>
        @forelse ($closedRooms as $closedRoom)
            <li>
                <strong>{{ $closedRoom->room }}</strong> — {{ $closedRoom->reason }}
            </li>
        @empty
            <li>Aucune salle fermée.</li>
        @endforelse
    </ul>
</div>
