<?php

namespace App\Filament\Resources\SurveyResponseResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AnswersRelationManager extends RelationManager
{
    protected static string $relationship = 'answers';
    protected static ?string $title = 'Rincian Jawaban Responden';
    protected static ?string $modelLabel = 'Jawaban';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('question.code')
                    ->label('Kode Soal')
                    ->badge(),
                Tables\Columns\TextColumn::make('question.question_text')
                    ->label('Pertanyaan')
                    ->wrap(),
                Tables\Columns\TextColumn::make('formatted_answer')
                    ->label('Jawaban Diberikan')
                    ->getStateUsing(function ($record): string {
                        if (!empty($record->answer_json)) {
                            return json_encode($record->answer_json, JSON_UNESCAPED_UNICODE);
                        }
                        return (string) ($record->answer_text ?? '-');
                    })
                    ->wrap(),
                Tables\Columns\TextColumn::make('score')
                    ->label('Skor Soal')
                    ->numeric(2),
            ]);
    }
}
