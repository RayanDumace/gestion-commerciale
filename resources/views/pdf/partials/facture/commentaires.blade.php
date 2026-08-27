{{-- Partial réutilisable pour les commentaires --}}
@if($facture->commentaire_impression)
    <div class="notes-box" style="margin-top: 18px; padding: 12px; border: 1px solid #d1d5db; background-color: #f9fafb; font-size: 9px; line-height: 1.5; color: #111827;">
        {!! $facture->commentaire_impression !!}
    </div>
@endif

@if($facture->commentaire)
    <div class="notes-box">
        <strong>Observations :</strong><br>
        {{ $facture->commentaire }}
    </div>
@endif

