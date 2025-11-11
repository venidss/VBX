<Global.Microsoft.VisualBasic.CompilerServices.DesignerGenerated()>
Partial Class TimerControl
    Inherits System.Windows.Forms.Form

    'Form overrides dispose to clean up the component list.
    <System.Diagnostics.DebuggerNonUserCode()>
    Protected Overrides Sub Dispose(disposing As Boolean)
        Try
            If disposing AndAlso components IsNot Nothing Then
                components.Dispose()
            End If
        Finally
            MyBase.Dispose(disposing)
        End Try
    End Sub

    'Required by the Windows Form Designer
    Private components As System.ComponentModel.IContainer

    'NOTE: The following procedure is required by the Windows Form Designer
    'It can be modified using the Windows Form Designer.  
    'Do not modify it using the code editor.
    <System.Diagnostics.DebuggerStepThrough()>
    Private Sub InitializeComponent()
        components = New ComponentModel.Container()
        Label1 = New Label()
        LabelTimeDisplay = New Label()
        TimerControl1 = New Timer(components)
        SuspendLayout()
        ' 
        ' Label1
        ' 
        Label1.AutoSize = True
        Label1.Font = New Font("Microsoft Sans Serif", 20.25F, FontStyle.Regular, GraphicsUnit.Point, CByte(0))
        Label1.Location = New Point(31, 125)
        Label1.Name = "Label1"
        Label1.Size = New Size(225, 31)
        Label1.TabIndex = 0
        Label1.Text = "The Time Now is:"
        ' 
        ' LabelTimeDisplay
        ' 
        LabelTimeDisplay.AutoSize = True
        LabelTimeDisplay.Font = New Font("Microsoft Sans Serif", 20.25F, FontStyle.Regular, GraphicsUnit.Point, CByte(0))
        LabelTimeDisplay.Location = New Point(262, 125)
        LabelTimeDisplay.Name = "LabelTimeDisplay"
        LabelTimeDisplay.Size = New Size(95, 31)
        LabelTimeDisplay.TabIndex = 1
        LabelTimeDisplay.Text = "Label2"
        ' 
        ' TimerControl1
        ' 
        ' 
        ' TimerControl
        ' 
        AutoScaleDimensions = New SizeF(7F, 15F)
        AutoScaleMode = AutoScaleMode.Font
        BackColor = SystemColors.MenuHighlight
        ClientSize = New Size(504, 289)
        Controls.Add(LabelTimeDisplay)
        Controls.Add(Label1)
        Name = "TimerControl"
        Text = "Using Timer Control"
        ResumeLayout(False)
        PerformLayout()
    End Sub

    Friend WithEvents Label1 As Label
    Friend WithEvents LabelTimeDisplay As Label
    Friend WithEvents TimerControl1 As Timer

End Class
