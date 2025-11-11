<Global.Microsoft.VisualBasic.CompilerServices.DesignerGenerated()> _
Partial Class CheckBox_MessageBox
    Inherits System.Windows.Forms.Form

    'Form overrides dispose to clean up the component list.
    <System.Diagnostics.DebuggerNonUserCode()> _
    Protected Overrides Sub Dispose(ByVal disposing As Boolean)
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
    <System.Diagnostics.DebuggerStepThrough()> _
    Private Sub InitializeComponent()
        Label1 = New Label()
        TextDisplay = New TextBox()
        CheckBox1 = New CheckBox()
        CheckBox2 = New CheckBox()
        CheckBox3 = New CheckBox()
        CheckBox4 = New CheckBox()
        CheckBox5 = New CheckBox()
        CheckBox6 = New CheckBox()
        CheckBox7 = New CheckBox()
        CheckBox8 = New CheckBox()
        SuspendLayout()
        ' 
        ' Label1
        ' 
        Label1.AutoSize = True
        Label1.Font = New Font("Microsoft Sans Serif", 12F, FontStyle.Bold, GraphicsUnit.Point, CByte(0))
        Label1.Location = New Point(164, 92)
        Label1.Name = "Label1"
        Label1.Size = New Size(232, 20)
        Label1.TabIndex = 0
        Label1.Text = "Choose your desired bank!!!"
        ' 
        ' TextDisplay
        ' 
        TextDisplay.Location = New Point(126, 44)
        TextDisplay.Multiline = True
        TextDisplay.Name = "TextDisplay"
        TextDisplay.Size = New Size(292, 45)
        TextDisplay.TabIndex = 1
        ' 
        ' CheckBox1
        ' 
        CheckBox1.AutoSize = True
        CheckBox1.Location = New Point(164, 124)
        CheckBox1.Name = "CheckBox1"
        CheckBox1.Size = New Size(84, 19)
        CheckBox1.TabIndex = 2
        CheckBox1.Text = "Metrobank"
        CheckBox1.UseVisualStyleBackColor = True
        ' 
        ' CheckBox2
        ' 
        CheckBox2.AutoSize = True
        CheckBox2.Location = New Point(164, 149)
        CheckBox2.Name = "CheckBox2"
        CheckBox2.Size = New Size(78, 19)
        CheckBox2.TabIndex = 3
        CheckBox2.Text = "Landbank"
        CheckBox2.UseVisualStyleBackColor = True
        ' 
        ' CheckBox3
        ' 
        CheckBox3.Location = New Point(164, 174)
        CheckBox3.Name = "CheckBox3"
        CheckBox3.Size = New Size(254, 21)
        CheckBox3.TabIndex = 4
        CheckBox3.Text = "Bank of the Philippines Island (BPI)"
        CheckBox3.UseVisualStyleBackColor = True
        ' 
        ' CheckBox4
        ' 
        CheckBox4.AutoSize = True
        CheckBox4.Location = New Point(164, 199)
        CheckBox4.Name = "CheckBox4"
        CheckBox4.Size = New Size(190, 19)
        CheckBox4.TabIndex = 5
        CheckBox4.Text = "Philippine National Bank (PNB)"
        CheckBox4.UseVisualStyleBackColor = True
        ' 
        ' CheckBox5
        ' 
        CheckBox5.AutoSize = True
        CheckBox5.Location = New Point(164, 224)
        CheckBox5.Name = "CheckBox5"
        CheckBox5.Size = New Size(134, 19)
        CheckBox5.TabIndex = 6
        CheckBox5.Text = "Banco De Oro (BDO)"
        CheckBox5.UseVisualStyleBackColor = True
        ' 
        ' CheckBox6
        ' 
        CheckBox6.AutoSize = True
        CheckBox6.Location = New Point(164, 249)
        CheckBox6.Name = "CheckBox6"
        CheckBox6.Size = New Size(95, 19)
        CheckBox6.TabIndex = 7
        CheckBox6.Text = "Sterling Bank"
        CheckBox6.UseVisualStyleBackColor = True
        ' 
        ' CheckBox7
        ' 
        CheckBox7.AutoSize = True
        CheckBox7.Location = New Point(164, 274)
        CheckBox7.Name = "CheckBox7"
        CheckBox7.Size = New Size(58, 19)
        CheckBox7.TabIndex = 8
        CheckBox7.Text = "Gcash"
        CheckBox7.UseVisualStyleBackColor = True
        ' 
        ' CheckBox8
        ' 
        CheckBox8.AutoSize = True
        CheckBox8.Location = New Point(164, 299)
        CheckBox8.Name = "CheckBox8"
        CheckBox8.Size = New Size(76, 19)
        CheckBox8.TabIndex = 9
        CheckBox8.Text = "Maribank"
        CheckBox8.UseVisualStyleBackColor = True
        ' 
        ' CheckBox_MessageBox
        ' 
        AutoScaleDimensions = New SizeF(7F, 15F)
        AutoScaleMode = AutoScaleMode.Font
        ClientSize = New Size(527, 401)
        Controls.Add(CheckBox8)
        Controls.Add(CheckBox7)
        Controls.Add(CheckBox6)
        Controls.Add(CheckBox5)
        Controls.Add(CheckBox4)
        Controls.Add(CheckBox3)
        Controls.Add(CheckBox2)
        Controls.Add(CheckBox1)
        Controls.Add(TextDisplay)
        Controls.Add(Label1)
        Name = "CheckBoxMessageBox"
        Text = "CheckBoxMessageBox"
        ResumeLayout(False)
        PerformLayout()
    End Sub

    Friend WithEvents Label1 As Label
    Friend WithEvents TextDisplay As TextBox
    Friend WithEvents CheckBox1 As CheckBox
    Friend WithEvents CheckBox2 As CheckBox
    Friend WithEvents CheckBox3 As CheckBox
    Friend WithEvents CheckBox4 As CheckBox
    Friend WithEvents CheckBox5 As CheckBox
    Friend WithEvents CheckBox6 As CheckBox
    Friend WithEvents CheckBox7 As CheckBox
    Friend WithEvents CheckBox8 As CheckBox
End Class
