<table><thead><tr>
@foreach($english?['Department','Annual reduced fee (IQD)','Morning cutoff (%)','Evening cutoff (%)','Admission poster']:['القسم','الأجر السنوي المخفض (د.ع)','الحد الصباحي (%)','الحد المسائي (%)','ملصق القبول'] as $heading)<th>{{ $heading }}</th>@endforeach
</tr></thead><tbody>
@foreach($rows as $row)
@php $depart=$departs[$row['department_id']]??null; @endphp
<tr><td>{{ $english?($depart?->depart_title_en?:$depart?->depart_title):$depart?->depart_title }}</td><td>{{ isset($row['annual_iqd'])?number_format($row['annual_iqd']):'—' }}</td><td>{{ \App\Support\AdmissionFees::cutoff($english?($row['morning_cutoff_en']??$row['morning_cutoff']??null):($row['morning_cutoff']??null),$english) }}</td><td>{{ \App\Support\AdmissionFees::cutoff($english?($row['evening_cutoff_en']??$row['evening_cutoff']??null):($row['evening_cutoff']??null),$english) }}</td><td>@if(!empty($row['poster_source']))<a href="{{ \App\Support\AdmissionFees::posterUrl($row['poster_source']) }}">{{ $english?'View poster':'عرض الملصق' }}</a>@else—@endif</td></tr>
@endforeach
</tbody></table>
